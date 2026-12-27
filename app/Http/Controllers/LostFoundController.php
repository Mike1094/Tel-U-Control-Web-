<?php

namespace App\Http\Controllers;

use App\Models\LostFoundClaim;
use App\Models\LostFoundItem;
use App\Notifications\ClaimSubmitted;
use App\Services\LostFoundMatchingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use App\Notifications\ItemFound;

class LostFoundController extends Controller
{
    public function __construct(protected LostFoundMatchingService $matchingService)
    {
    }
    public function index(Request $request)
    {
        $query = LostFoundItem::with('user');
        if (Schema::hasTable('lost_found_claims')) {
            $query->withCount('claims');
        }

        if ($request->filled('jenis') && in_array($request->jenis, ['hilang', 'ditemukan'])) {
            $query->where('jenis', $request->jenis);
        }

        if ($request->filled('status') && in_array($request->status, ['open', 'pending', 'claimed', 'resolved'])) {
            $query->where('status', $request->status);
        } else {
            $query->whereIn('status', ['open', 'pending', 'claimed']);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhere('lokasi_ditemukan', 'like', "%{$search}%");
            });
        }

        $items = $query->latest()->get();
        return view('lost-found.index', compact('items'));
    }

    public function show(Request $request, LostFoundItem $lostFoundItem)
    {
        $canViewClaims = in_array(Auth::user()->role, ['admin', 'satpam'])
            || Auth::id() === $lostFoundItem->user_id;

        $relations = ['user', 'linkedLostItem.user'];
        $myClaim = null;

        if (Schema::hasTable('lost_found_claims')) {
            if ($canViewClaims) {
                $relations[] = 'claims.user';
                $relations[] = 'claims.verifier';
                $lostFoundItem->load($relations);
            } else {
                $lostFoundItem->load($relations);
                $lostFoundItem->setRelation('claims', collect());
                $myClaim = LostFoundClaim::where('lost_found_item_id', $lostFoundItem->id)
                    ->where('user_id', Auth::id())
                    ->latest()
                    ->first();
            }
        } else {
            $lostFoundItem->load($relations);
            $lostFoundItem->setRelation('claims', collect());
        }

        $linkedFoundItems = LostFoundItem::with('user')
            ->where('linked_lost_id', $lostFoundItem->id)
            ->latest()
            ->get();

        $matchResult = $this->matchingService->getMatchesForItem(
            $lostFoundItem,
            $request->boolean('recalculate')
        );

        return view('lost-found.show', compact(
            'lostFoundItem',
            'linkedFoundItems',
            'canViewClaims',
            'myClaim',
            'matchResult'
        ));
    }

    public function create(Request $request)
    {
        // Get lost items for linking (when reporting found item)
        $lostItems = LostFoundItem::with('user')->where('jenis', 'hilang')->where('status', 'open')->get();

        return view('lost-found.create', [
            'lostItems' => $lostItems,
            'jenis' => $request->query('jenis', 'hilang'),
            'linked_lost_id' => $request->query('linked_lost_id')
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'jenis' => 'required|in:hilang,ditemukan',
            'deskripsi' => 'required|string',
            'lokasi_ditemukan' => 'required|string',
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
            'status' => 'open',
            'linked_lost_id' => $request->linked_lost_id,
        ]);

        // Notify owner if found item is linked to a lost item
        if ($request->jenis === 'ditemukan' && $request->linked_lost_id) {
            $lostItem = LostFoundItem::find($request->linked_lost_id);
            if ($lostItem) {
                $lostItem->update(['status' => 'claimed']);
            }
        }

        $this->matchingService->syncMatchesOnItemChange($item);

        return redirect()->route('lost-found.index')->with('success', 'Barang berhasil dilaporkan!');
    }

    public function update(Request $request, LostFoundItem $lostFoundItem)
    {
        // Allow Admin, Satpam, or Owner to mark as resolved
        if (!in_array(Auth::user()->role, ['admin', 'satpam']) && Auth::id() !== $lostFoundItem->user_id) {
            abort(403);
        }

        $lostFoundItem->update(['status' => 'resolved']);
        $this->matchingService->syncMatchesOnItemChange($lostFoundItem);
        return back()->with('success', 'Status barang diperbarui menjadi selesai!');
    }

    public function updateStatus(Request $request, LostFoundItem $lostFoundItem)
    {
        // Only Admin, Satpam, or Owner can update status
        if (!in_array(Auth::user()->role, ['admin', 'satpam']) && Auth::id() !== $lostFoundItem->user_id) {
            abort(403);
        }

        $request->validate([
            'status' => 'required|in:open,claimed,resolved'
        ]);

        $lostFoundItem->update(['status' => $request->status]);
        $this->matchingService->syncMatchesOnItemChange($lostFoundItem);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status laporan barang diperbarui!',
                'status' => $lostFoundItem->status,
            ]);
        }

        return back()->with('success', 'Status laporan barang diperbarui!');
    }

    public function storeClaim(Request $request, LostFoundItem $lostFoundItem)
    {
        if ($lostFoundItem->status === 'resolved') {
            $msg = 'Barang ini sudah berstatus selesai (resolved) dan tidak dapat diklaim lagi.';
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        if (Auth::id() === $lostFoundItem->user_id) {
            $msg = 'Anda tidak dapat mengajukan klaim pada laporan yang Anda buat sendiri.';
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $hasPendingClaim = LostFoundClaim::where('lost_found_item_id', $lostFoundItem->id)
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingClaim) {
            $msg = 'Anda sudah memiliki pengajuan klaim yang sedang menunggu verifikasi untuk barang ini.';
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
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

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pengajuan klaim berhasil dikirim dan menunggu verifikasi.',
                'data' => $claim->load('user'),
            ], 201);
        }

        return back()->with('success', 'Pengajuan klaim berhasil dikirim dan sedang menunggu verifikasi.');
    }

    public function verifyClaim(Request $request, LostFoundClaim $claim)
    {
        $lostFoundItem = $claim->lostFoundItem;

        if (!in_array(Auth::user()->role, ['admin', 'satpam']) && Auth::id() !== $lostFoundItem->user_id) {
            abort(403, 'Anda tidak memiliki otorisasi untuk memverifikasi klaim ini.');
        }

        if ($claim->status !== 'pending') {
            $msg = 'Pengajuan klaim ini sudah diverifikasi sebelumnya.';
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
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

        $msg = $request->action === 'approve'
            ? 'Klaim disetujui. Status barang diperbarui menjadi diklaim (claimed).'
            : 'Pengajuan klaim ditolak.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $claim->fresh()->load(['user', 'verifier', 'lostFoundItem']),
            ]);
        }

        return back()->with('success', $msg);
    }

    public function destroy(LostFoundItem $lostFoundItem)
    {
        // Check authorization: owner or admin
        if (Auth::id() !== $lostFoundItem->user_id && Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        if ($lostFoundItem->foto) {
            Storage::disk('public')->delete($lostFoundItem->foto);
        }

        if (Schema::hasTable('lost_found_claims')) {
            foreach ($lostFoundItem->claims as $claim) {
                if ($claim->foto_bukti) {
                    Storage::disk('public')->delete($claim->foto_bukti);
                }
            }
        }

        $this->matchingService->syncMatchesOnItemChange($lostFoundItem, true);
        $lostFoundItem->delete();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Laporan barang berhasil dihapus.'
            ]);
        }

        return back()->with('success', 'Laporan barang berhasil dihapus.');
    }

    public function recalculateMatches(Request $request, LostFoundItem $lostFoundItem)
    {
        $matchResult = $this->matchingService->recalculateForItem($lostFoundItem);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Perhitungan kecocokan TF-IDF & Cosine Similarity selesai.',
                'matching' => $matchResult,
            ]);
        }

        return redirect()
            ->route('lost-found.show', $lostFoundItem)
            ->with('success', 'Rekomendasi kecocokan TF-IDF + Cosine Similarity berhasil dihitung ulang.');
    }

    public function markCandidate(Request $request, LostFoundItem $lostFoundItem, LostFoundItem $candidateItem)
    {
        if (!in_array(Auth::user()->role, ['admin', 'satpam']) && Auth::id() !== $lostFoundItem->user_id) {
            abort(403, 'Hanya pelapor, admin, atau satpam yang dapat menandai kandidat kecocokan.');
        }

        $request->validate([
            'action' => 'required|in:mark,unmark',
        ]);

        $targetStatus = $request->action === 'mark' ? 'marked' : 'suggested';
        $result = $this->matchingService->markCandidate($lostFoundItem, $candidateItem, Auth::id(), $targetStatus);

        $msg = $targetStatus === 'marked'
            ? "Kandidat \"{$candidateItem->nama_barang}\" ditandai sebagai kecocokan potensial."
            : "Tanda kandidat pada \"{$candidateItem->nama_barang}\" dibatalkan.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $result,
            ]);
        }

        return back()->with('success', $msg);
    }
}
