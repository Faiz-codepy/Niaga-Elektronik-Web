<?php

require_once __DIR__ . "/Model.php";

class DetailPembelian extends Model
{
    public function semua(int $id): array
    {
        $sql = "SELECT d.*, p.nama_produk, p.merek, p.spesifikasi, (d.jumlah * d.harga_beli) AS subtotal
                FROM DETAIL_PEMBELIAN d
                JOIN PRODUK p ON p.id_produk = d.id_produk
                WHERE d.id_pembelian = ?
                ORDER BY p.nama_produk";

        return $this->run($sql, [$id])->fetchAll();
    }

    public function tambah(int $id, array $d): void
    {
        $b = $this->run(
            "SELECT status FROM PEMBELIAN WHERE id_pembelian = ?",
            [$id]
        )->fetch();

        if (!$b || $b["status"] !== "dipesan") {
            throw new RuntimeException("Detail hanya dapat ditambahkan saat pembelian berstatus dipesan.");
        }

        $sql = "INSERT INTO DETAIL_PEMBELIAN (id_pembelian, id_produk, jumlah, harga_beli)
                VALUES (?, ?, ?, ?)";

        $this->run($sql, [
            $id,
            $d["id_produk"],
            $d["jumlah"],
            $d["harga_beli"]
        ]);
    }

    public function hapus(int $id, string $produk): void
    {
        $b = $this->run(
            "SELECT status FROM PEMBELIAN WHERE id_pembelian = ?",
            [$id]
        )->fetch();

        if (!$b || $b["status"] !== "dipesan") {
            throw new RuntimeException("Detail hanya dapat dihapus saat pembelian berstatus dipesan.");
        }

        $this->run(
            "DELETE FROM DETAIL_PEMBELIAN WHERE id_pembelian = ? AND id_produk = ?",
            [$id, $produk]
        );
    }

    public function total(int $id): int
    {
        $r = $this->run(
            "SELECT COALESCE(SUM(jumlah * harga_beli), 0) AS total FROM DETAIL_PEMBELIAN WHERE id_pembelian = ?",
            [$id]
        )->fetch();

        return (int) $r["total"];
    }
}