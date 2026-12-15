<?php

require_once __DIR__ . "/Model.php";

class Pembelian extends Model
{
    public function semua(): array
    {
        $sql = "SELECT b.*, s.nama_supplier,
                       (SELECT COALESCE(SUM(d.jumlah * d.harga_beli), 0)
                        FROM DETAIL_PEMBELIAN d
                        WHERE d.id_pembelian = b.id_pembelian) AS total
                FROM PEMBELIAN b
                JOIN SUPPLIER s ON s.id_supplier = b.id_supplier
                ORDER BY b.tgl_pesan DESC, b.id_pembelian DESC";

        return $this->run($sql)->fetchAll();
    }

    public function cari(int $id): ?array
    {
        $sql = "SELECT b.*, s.nama_supplier
                FROM PEMBELIAN b
                JOIN SUPPLIER s ON s.id_supplier = b.id_supplier
                WHERE b.id_pembelian = ?";

        $r = $this->run($sql, [$id])->fetch();

        return $r ?: null;
    }

    public function tambah(array $d): void
    {
        $sql = "INSERT INTO PEMBELIAN (id_pembelian, id_supplier, no_nota, tgl_pesan, tgl_terima, status)
                VALUES (?, ?, ?, ?, NULL, 'dipesan')";

        $this->run($sql, [
            $d["id_pembelian"],
            $d["id_supplier"],
            $d["no_nota"] ?: null,
            $d["tgl_pesan"],
        ]);
    }

    public function ubahStatus(int $id, string $status, ?string $tglTerima = null): void
    {
        $this->db->beginTransaction();

        try {
            $old = $this->run(
                "SELECT status FROM PEMBELIAN WHERE id_pembelian = ? FOR UPDATE",
                [$id]
            )->fetch();

            if (!$old) {
                throw new RuntimeException("Pembelian tidak ditemukan.");
            }

            if ($status === "diterima" && $old["status"] !== "diterima") {
                if ($old["status"] !== "lunas") {
                    throw new RuntimeException("Pembelian harus berstatus lunas sebelum diterima.");
                }

                $sqlUpdateStok = "UPDATE PRODUK p
                                  JOIN DETAIL_PEMBELIAN d ON d.id_produk = p.id_produk
                                  SET p.stok = p.stok + d.jumlah
                                  WHERE d.id_pembelian = ?";

                $this->run($sqlUpdateStok, [$id]);
            }

            if ($old["status"] === "diterima" && $status !== "diterima") {
                throw new RuntimeException("Status diterima tidak dapat diubah karena stok sudah ditambahkan.");
            }

            $tglTerimaFinal = $status === "diterima" ? ($tglTerima ?: date("Y-m-d")) : null;

            $this->run(
                "UPDATE PEMBELIAN SET status = ?, tgl_terima = ? WHERE id_pembelian = ?",
                [$status, $tglTerimaFinal, $id]
            );

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function hapus(int $id): void
    {
        $this->run("DELETE FROM PEMBELIAN WHERE id_pembelian = ?", [$id]);
    }

    public function cariKata(string $kata): array
    {
        $sql = "SELECT b.*, s.nama_supplier,
                       (SELECT COALESCE(SUM(d.jumlah * d.harga_beli), 0)
                        FROM DETAIL_PEMBELIAN d
                        WHERE d.id_pembelian = b.id_pembelian) AS total
                FROM PEMBELIAN b
                JOIN SUPPLIER s ON s.id_supplier = b.id_supplier
                WHERE CAST(b.id_pembelian AS CHAR) LIKE ? OR b.no_nota LIKE ? OR s.nama_supplier LIKE ? OR b.status LIKE ?
                ORDER BY b.tgl_pesan DESC, b.id_pembelian DESC";

        return $this->run($sql, ["%$kata%", "%$kata%", "%$kata%", "%$kata%"])->fetchAll();
    }
}