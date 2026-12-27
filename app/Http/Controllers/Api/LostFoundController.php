<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LostFoundClaim;
use App\Models\LostFoundItem;
use App\Models\User;
use App\Notifications\ClaimSubmitted;
use App\Notifications\ItemFound;
use App\Services\LostFoundMatchingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class LostFoundController extends Controller
{
    public function __construct(protected LostFoundMatchingService $matchingService)
    {
    }
    /**
     * Display a listing of lost/found items
     */
    public function index(Request $request)
    {
        $query = LostFoundItem::with('user');

        // Filter by type (jenis: hilang/ditemukan)
        if ($request->has('jenis')) {
            $query->where('jenis', $request->jenis);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        } else {
            // Default: show only open and pending items
            $query->whereIn('status', ['open', 'pending', 'claimed']);
        }

        // Filter by user (my items)
        if ($request->boolean('my_items')) {
            $query->where('user_id', Auth::id());
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhere('lokasi_ditemukan', 'like', "%{$search}%");
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        // Mapper
        if ($sortBy === 'nama') $sortBy = 'nama_barang';
        if ($sortBy === 'lokasi') $sortBy = 'lokasi_ditemukan';
        
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $items = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    /**
     * Store a newly created lost/found item
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'jenis' => 'required|in:hilang,ditemukan',
            'deskripsi' => 'required|string',
            'lokasi_ditemukan' => 'required|string|max:255',
            'foto' => 'nullable|image|max:2048',
            'linked_lost_id' => 'nullable|exists:lost_found_items,id',
        ]);

        $imagePath = null;
        if ($request->hasFile('foto')) {
            $imagePath = $request->file('foto')->store('lost-found-images', 'public');
        }

        $item = LostFoundItem::create([
            'user_id' => Auth::id(),
            'nama_barang' => $request->nama_barang,
            'jenis' => $request->jenis,
            'deskripsi' => $request->deskripsi,
            'lokasi_ditemukan' => $request->lokasi_ditemukan,
            'foto' => $imagePath,
            'status' => 'pending', // Needs admin approval
            'linked_lost_id' => $request->linked_lost_id,
        ]);

        // If this is a "Found" item linked to a "Lost" item, notify the owner
        if ($request->jenis === 'ditemukan' && $request->linked_lost_id) {
            $lostItem = LostFoundItem::find($request->linked_lost_id);
            if ($lostItem) {
                $lostItem->update(['status' => 'claimed']);
                if ($lostItem->user) {
                    $lostItem->user->notify(new ItemFound(Auth::user()->name, $request->nama_barang));
                }
            }
        }

        $this->matchingService->syncMatchesOnItemChange($item);

        $message = $request->jenis === 'hilang' 
            ? 'Laporan barang hilang berhasil dibuat!'
            : 'Laporan barang temuan berhasil dibuat!';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $item->load('user'),
            'matching' => $this->serializeMatchesPayload($this->matchingService->getMatchesForItem($item)),
        ], 201);
    }

    /**
     * Display the specified item
     */
    public function show(LostFoundItem $lostFoundItem)
    {
        $canViewClaims = Auth::user()->isAdmin()
            || Auth::user()->isSatpam()
            || Auth::id() === $lostFoundItem->user_id;

        $relations = ['user', 'linkedLostItem'];
        if ($canViewClaims) {
            $relations[] = 'claims.user';
            $relations[] = 'claims.verifier';
            $lostFoundItem->load($relations);
        } else {
            $lostFoundItem->load($relations);
            $lostFoundItem->setRelation('claims', collect());
        }

        return response()->json([
            'success' => true,
            'data' => $lostFoundItem,
            'matching' => $this->serializeMatchesPayload($this->matchingService->getMatchesForItem($lostFoundItem)),
        ]);
    }

    /**
     * Update the specified item
     */
    public function update(Request $request, LostFoundItem $lostFoundItem)
    {
        // Check authorization
        if (Auth::id() !== $lostFoundItem->user_id && !Auth::user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Anda tidak memiliki akses untuk mengubah data ini.',
            ], 403);
        }

        $request->validate([
            'nama_barang' => 'sometimes|string|max:255',
            'deskripsi' => 'sometimes|string',
            'lokasi_ditemukan' => 'sometimes|string|max:255',
            'foto' => 'nullable|image|max:2048',
            'status' => 'sometimes|in:pending,open,resolved,claimed,rejected',
        ]);

        // Only admin can update status
        if (!Auth::user()->isAdmin()) {
            $request->request->remove('status');
        }

        if ($request->hasFile('foto')) {
            // Delete old image
            if ($lostFoundItem->foto) {
                Storage::disk('public')->delete($lostFoundItem->foto);
            }
            $lostFoundItem->foto = $request->file('foto')->store('lost-found-images', 'public');
        }

        $lostFoundItem->update($request->only(['nama_barang', 'deskripsi', 'lokasi_ditemukan', 'status']));
        $this->matchingService->syncMatchesOnItemChange($lostFoundItem);

        return response()->json([
            'success' => true,
            'message' => 'Data barang berhasil diperbarui!',
            'data' => $lostFoundItem->fresh()->load('user'),
        ]);
    }

    /**
     * Update item status (Admin only)
     */
    public function updateStatus(Request $request, LostFoundItem $lostFoundItem)
    {
        $request->validate([
            'status' => 'required|in:pending,open,resolved,claimed,rejected',
        ]);

        $lostFoundItem->update(['status' => $request->status]);
        $this->matchingService->syncMatchesOnItemChange($lostFoundItem);

        return response()->json([
            'success' => true,
            'message' => 'Status barang berhasil diperbarui!',
            'data' => $lostFoundItem->fresh()->load('user'),
        ]);
    }

    /**
     * Confirm item return (resolve claim)
     */
    public function confirmReturn(Request $request, LostFoundItem $lostFoundItem)
    {
        // Only owner or admin can confirm
        if (Auth::id() !== $lostFoundItem->user_id && !Auth::user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        $lostFoundItem->update(['status' => 'resolved']);
        $this->matchingService->syncMatchesOnItemChange($lostFoundItem);

        return response()->json([
            'success' => true,
            'message' => 'Konfirmasi pengembalian barang berhasil!',
            'data' => $lostFoundItem->fresh()->load('user'),
        ]);
    }

    /**
     * Remove the specified item
     */
    public function destroy(LostFoundItem $lostFoundItem)
    {
        // Check authorization
        if (Auth::id() !== $lostFoundItem->user_id && !Auth::user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Anda tidak memiliki akses untuk menghapus data ini.',
            ], 403);
        }

        // Delete image if exists
        if ($lostFoundItem->foto) {
            Storage::disk('public')->delete($lostFoundItem->foto);
        }

        $this->matchingService->syncMatchesOnItemChange($lostFoundItem, true);
        $lostFoundItem->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data barang berhasil dihapus!',
        ]);
    }

    /**
     * Get TF-IDF & Cosine Similarity match recommendations for a lost/found item
     */
    public function matches(Request $request, LostFoundItem $lostFoundItem)
    {
        $request->validate([
            'threshold' => 'nullable|numeric|min:0|max:1',
            'force' => 'nullable|boolean',
        ]);

        $threshold = $request->filled('threshold') ? (float) $request->threshold : null;
        $force = $request->boolean('force');
        $result = $this->matchingService->getMatchesForItem($lostFoundItem, $force, $threshold);

        return response()->json([
            'success' => true,
            'data' => $this->serializeMatchesPayload($result),
        ]);
    }

    /**
     * Recalculate TF-IDF & Cosine Similarity matches for a lost/found item
     */
    public function recalculateMatches(Request $request, LostFoundItem $lostFoundItem)
    {
        $request->validate([
            'threshold' => 'nullable|numeric|min:0|max:1',
        ]);

        $threshold = $request->filled('threshold') ? (float) $request->threshold : null;
        $result = $this->matchingService->recalculateForItem($lostFoundItem, $threshold);

        return response()->json([
            'success' => true,
            'message' => 'Kecocokan TF-IDF & Cosine Similarity berhasil dihitung ulang.',
            'data' => $this->serializeMatchesPayload($result),
        ]);
    }

    /**
     * Re-index all active lost & found items (Admin / Satpam)
     */
    public function reindexAll(Request $request)
    {
        $request->validate([
            'threshold' => 'nullable|numeric|min:0|max:1',
        ]);

        $threshold = $request->filled('threshold') ? (float) $request->threshold : null;
        $summary = $this->matchingService->recalculateAll($threshold);

        return response()->json([
            'success' => true,
            'message' => 'Re-indexing pencocokan TF-IDF & Cosine Similarity selesai.',
            'data' => $summary,
        ]);
    }

    /**
     * Mark or unmark a candidate match
     */
    public function markCandidate(Request $request, LostFoundItem $lostFoundItem, LostFoundItem $candidateItem)
    {
        if (!Auth::user()->isAdmin() && !Auth::user()->isSatpam() && Auth::id() !== $lostFoundItem->user_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Hanya pelapor, admin, atau satpam yang dapat menandai kandidat.',
            ], 403);
        }

        $request->validate([
            'action' => 'required|in:mark,unmark',
        ]);

        $status = $request->action === 'mark' ? 'marked' : 'suggested';
        $result = $this->matchingService->markCandidate($lostFoundItem, $candidateItem, Auth::id(), $status);

        return response()->json([
            'success' => true,
            'message' => $status === 'marked'
                ? 'Kandidat berhasil ditandai.'
                : 'Tanda kandidat dibatalkan.',
            'data' => $result,
        ]);
    }

    protected function serializeMatchesPayload(array $matchResult): array
    {
        $recommendations = array_map(function (array $rec) {
            /** @var LostFoundItem $cand */
            $cand = $rec['candidate_item'];
            return [
                'candidate_item' => [
                    'id' => $cand->id,
                    'nama_barang' => $cand->nama_barang,
                    'jenis' => $cand->jenis,
                    'status' => $cand->status,
                    'lokasi_ditemukan' => $cand->lokasi_ditemukan,
                    'deskripsi' => $cand->deskripsi,
                    'foto_url' => $cand->foto ? Storage::url($cand->foto) : null,
                    'user' => $cand->user ? [
                        'id' => $cand->user->id,
                        'name' => $cand->user->name,
                        'role' => $cand->user->role,
                    ] : null,
                    'created_at' => optional($cand->created_at)->toIso8601String(),
                ],
                'similarity_score' => $rec['similarity_score'],
                'similarity_percent' => $rec['similarity_percent'],
                'match_level' => $rec['match_level'],
                'match_level_key' => $rec['match_level_key'],
                'top_matched_terms' => $rec['top_matched_terms'],
                'candidate_status' => $rec['candidate_status'],
                'marked_by' => $rec['marked_by'],
                'computed_at' => $rec['computed_at'],
            ];
        }, $matchResult['recommendations']);

        $matchResult['recommendations'] = $recommendations;
        return $matchResult;
    }

    /**
     * List claims for a lost/found item (Reporter, Admin, and Satpam only)
     */
    public function claims(LostFoundItem $lostFoundItem)
    {
        if (!Auth::user()->isAdmin() && !Auth::user()->isSatpam() && Auth::id() !== $lostFoundItem->user_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Hanya pelapor, admin, dan satpam yang dapat melihat pengajuan klaim.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $lostFoundItem->claims()->with(['user', 'verifier'])->get(),
        ]);
    }

    /**
     * Submit a claim for a lost/found item
     */
    public function storeClaim(Request $request, LostFoundItem $lostFoundItem)
    {
        if ($lostFoundItem->status === 'resolved') {
            return response()->json([
                'success' => false,
                'message' => 'Barang ini sudah berstatus selesai (resolved).',
            ], 422);
        }

        if (Auth::id() === $lostFoundItem->user_id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat mengklaim laporan Anda sendiri.',
            ], 422);
        }

        $hasPending = LostFoundClaim::where('lost_found_item_id', $lostFoundItem->id)
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->exists();

        if ($hasPending) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah memiliki pengajuan klaim yang masih menunggu verifikasi.',
            ], 422);
        }

        $request->validate([
            'keterangan_klaim' => 'required|string|min:5',
            'kontak_pengklaim' => 'required|string|max:50',
            'foto_bukti' => 'nullable|image|max:2048',
        ]);

        $proofPath = null;
        if ($request->hasFile('foto_bukti')) {
            $proofPath = $request->file('foto_bukti')->store('lost-found-claims', 'public');
        }

        $claim = LostFoundClaim::create([
            'lost_found_item_id' => $lostFoundItem->id,
            'user_id' => Auth::id(),
            'keterangan_klaim' => $request->keterangan_klaim,
            'kontak_pengklaim' => $request->kontak_pengklaim,
            'foto_bukti' => $proofPath,
            'status' => 'pending',
        ]);

        if ($lostFoundItem->user) {
            $lostFoundItem->user->notify(new ClaimSubmitted(
                Auth::user()->name,
                $lostFoundItem->nama_barang,
                $lostFoundItem->id
            ));
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan klaim berhasil dikirim!',
            'data' => $claim->load('user'),
        ], 201);
    }

    /**
     * Verify (approve/reject) a claim
     */
    public function verifyClaim(Request $request, LostFoundClaim $claim)
    {
        $lostFoundItem = $claim->lostFoundItem;

        if (!Auth::user()->isAdmin() && !Auth::user()->isSatpam() && Auth::id() !== $lostFoundItem->user_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        if ($claim->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan klaim ini sudah diverifikasi.',
            ], 422);
        }

        $request->validate([
            'action' => 'required|in:approve,reject',
            'catatan_verifikasi' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($request, $claim, $lostFoundItem) {
            if ($request->action === 'approve') {
                $claim->update([
                    'status' => 'approved',
                    'verified_by' => Auth::id(),
                    'catatan_verifikasi' => $request->catatan_verifikasi,
                    'verified_at' => now(),
                ]);

                LostFoundClaim::where('lost_found_item_id', $lostFoundItem->id)
                    ->where('id', '!=', $claim->id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'rejected',
                        'verified_by' => Auth::id(),
                        'catatan_verifikasi' => 'Klaim lain untuk barang ini telah disetujui.',
                        'verified_at' => now(),
                    ]);

                $lostFoundItem->update(['status' => 'claimed']);
            } else {
                $claim->update([
                    'status' => 'rejected',
                    'verified_by' => Auth::id(),
                    'catatan_verifikasi' => $request->catatan_verifikasi,
                    'verified_at' => now(),
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => $request->action === 'approve' ? 'Klaim disetujui!' : 'Klaim ditolak!',
            'data' => $claim->fresh()->load(['user', 'verifier', 'lostFoundItem']),
        ]);
    }

    /**
     * Get lost/found statistics
     */
    public function statistics()
    {
        $stats = [
            'total' => LostFoundItem::count(),
            'lost_open' => LostFoundItem::where('jenis', 'hilang')->where('status', 'open')->count(),
            'lost_resolved' => LostFoundItem::where('jenis', 'hilang')->where('status', 'resolved')->count(),
            'found_open' => LostFoundItem::where('jenis', 'ditemukan')->where('status', 'open')->count(),
            'found_resolved' => LostFoundItem::where('jenis', 'ditemukan')->where('status', 'resolved')->count(),
            'pending' => LostFoundItem::where('status', 'pending')->count(),
            'claimed' => LostFoundItem::where('status', 'claimed')->count(),
            'this_week' => LostFoundItem::where('created_at', '>=', now()->startOfWeek())->count(),
            'this_month' => LostFoundItem::where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }
}
