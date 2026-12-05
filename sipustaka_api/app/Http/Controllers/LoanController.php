<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    // GET /api/loans - daftar peminjaman milik pengguna yang login
    public function index(Request $request): JsonResponse
    {
        $loans = $request->user()->loans()->with('book')->latest()->get();

        return response()->json($loans);
    }

    // GET /api/loans/{id} - satu peminjaman (hanya milik sendiri)
    public function show(Request $request, int|string $id): JsonResponse
    {
        return response()->json($this->findOwnedLoan($request, $id)->load('book'));
    }

    // POST /api/loans - pinjam buku (stok berkurang 1)
    public function store(StoreLoanRequest $request): JsonResponse
    {
        $data = $request->validated();

        $loan = DB::transaction(function () use ($request, $data) {
            $book = Book::lockForUpdate()->findOrFail($data['book_id']);

            if ($book->stok < 1) {
                return null;
            }

            $book->decrement('stok');

            // user_id otomatis diisi dengan ID pengguna yang login
            return $request->user()->loans()->create([
                'book_id'         => $book->id,
                'tanggal_pinjam'  => $data['tanggal_pinjam'] ?? now()->toDateString(),
                'tanggal_kembali' => $data['tanggal_kembali'] ?? null,
                'status'          => 'Dipinjam',
            ]);
        });

        if (! $loan) {
            return response()->json([
                'message' => 'Stok buku habis',
                'errors'  => ['book_id' => ['Stok buku habis.']],
            ], 422);
        }

        return response()->json($loan->load('book'), 201);
    }

    // PATCH /api/loans/{id} - ubah peminjaman (hanya milik sendiri)
    public function update(UpdateLoanRequest $request, int|string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, $id);
        $data = $request->validated();

        DB::transaction(function () use ($loan, &$data) {
            $statusBaru = $data['status'] ?? $loan->status;

            if ($loan->status === 'Dipinjam' && $statusBaru === 'Dikembalikan') {
                // Buku dikembalikan: stok bertambah 1
                $loan->book()->increment('stok');
                $data['tanggal_kembali'] = $data['tanggal_kembali'] ?? now()->toDateString();
            } elseif ($loan->status === 'Dikembalikan' && $statusBaru === 'Dipinjam') {
                // Status dikembalikan menjadi dipinjam lagi: stok berkurang 1
                $book = Book::lockForUpdate()->find($loan->book_id);

                if (! $book || $book->stok < 1) {
                    abort(422, 'Stok buku habis');
                }

                $book->decrement('stok');
                $data['tanggal_kembali'] = $data['tanggal_kembali'] ?? null;
            }

            $loan->update($data);
        });

        return response()->json($loan->fresh()->load('book'));
    }

    // DELETE /api/loans/{id} - hapus peminjaman (hanya milik sendiri)
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, $id);

        DB::transaction(function () use ($loan) {
            // Jika buku masih dipinjam, kembalikan stoknya
            if ($loan->status === 'Dipinjam') {
                $loan->book()->increment('stok');
            }

            $loan->delete();
        });

        return response()->json(['message' => 'Peminjaman berhasil dihapus']);
    }

    // Mencari peminjaman, 404 jika tidak ada, 403 jika bukan milik pengguna
    private function findOwnedLoan(Request $request, int|string $id): Loan
    {
        $loan = Loan::find($id);

        if (! $loan) {
            abort(404, 'Peminjaman tidak ditemukan');
        }

        if ($loan->user_id != $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk peminjaman ini');
        }

        return $loan;
    }
}
