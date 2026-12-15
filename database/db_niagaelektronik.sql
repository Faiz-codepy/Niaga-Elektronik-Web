CREATE DATABASE IF NOT EXISTS db_niagaelektronik
    DEFAULT CHARACTER SET = 'utf8mb4';
USE db_niagaelektronik;

CREATE TABLE IF NOT EXISTS SUPPLIER (
    id_supplier INT PRIMARY KEY,
    nama_supplier VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS SALES (
    id_sales INT PRIMARY KEY,
    nama_sales VARCHAR(100) NOT NULL,
    no_hp VARCHAR(15) NOT NULL,
    id_supplier INT NOT NULL,
    CONSTRAINT no_hp_unique UNIQUE (no_hp),
    CONSTRAINT sales_supplier_unique UNIQUE (id_supplier),
    CONSTRAINT fk_sales_supplier FOREIGN KEY (id_supplier)
        REFERENCES SUPPLIER(id_supplier)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS PRODUK (
    id_produk VARCHAR(15) PRIMARY KEY,
    nama_produk VARCHAR(100) NOT NULL,
    merek VARCHAR(50),
    spesifikasi VARCHAR(150),
    stok INT NOT NULL DEFAULT 0,
    CONSTRAINT cek_stok CHECK (stok >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS PENAWARAN_PRODUK (
    id_supplier INT NOT NULL,
    id_produk VARCHAR(15) NOT NULL,
    harga INT NOT NULL,
    PRIMARY KEY (id_supplier, id_produk),
    CONSTRAINT fk_produk_supplier FOREIGN KEY (id_supplier)
        REFERENCES SUPPLIER(id_supplier) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_produk FOREIGN KEY (id_produk)
        REFERENCES PRODUK(id_produk) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT cek_harga CHECK (harga >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS PEMBELIAN (
    id_pembelian INT PRIMARY KEY,
    id_supplier INT NOT NULL,
    no_nota VARCHAR(50),
    tgl_pesan DATE NOT NULL,
    tgl_terima DATE,
    status ENUM('dipesan','lunas','diterima','batal') NOT NULL DEFAULT 'dipesan',
    CONSTRAINT no_nota_unique UNIQUE (no_nota),
    CONSTRAINT fk_pembelian_supplier FOREIGN KEY (id_supplier)
        REFERENCES SUPPLIER(id_supplier) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS DETAIL_PEMBELIAN (
    id_pembelian INT NOT NULL,
    id_produk VARCHAR(15) NOT NULL,
    jumlah INT NOT NULL,
    harga_beli INT NOT NULL,
    PRIMARY KEY (id_pembelian, id_produk),
    CONSTRAINT fk_detail_pembelian FOREIGN KEY (id_pembelian)
        REFERENCES PEMBELIAN(id_pembelian) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_detail_produk FOREIGN KEY (id_produk)
        REFERENCES PRODUK(id_produk) ON UPDATE CASCADE,
    CONSTRAINT cek_jumlah CHECK (jumlah > 0),
    CONSTRAINT cek_harga_beli CHECK (harga_beli >= 0)
) ENGINE=InnoDB;

-- Data contoh dari studi kasus (jalankan sekali pada database kosong).
INSERT INTO SUPPLIER VALUES
(1,'PT.SINARJAYA'),(2,'PT.MAKMUR'),(3,'PT.JAYA ABADI');

INSERT INTO SALES VALUES
(1,'nana','089512345688',1),
(2,'eren','087867564678',2),
(3,'dudul','08967323278899',3);

INSERT INTO PRODUK (id_produk,nama_produk,merek,spesifikasi) VALUES
('LH1','Lampu LED','HEROIC','3W'),
('LH2','Lampu LED','HEROIC','5W'),
('KS1','Kabel Serabut','NATIONAL','2x0,75 mm 50M'),
('KS2','Kabel Serabut','NATIONAL','2x1,5 mm 50M'),
('KS3','Kabel Serabut','NATIONAL','2x2,5 mm 50M'),
('VS1','Steker AC','VISALUX','V 9848 P'),
('VT','Tespen','VISALUX','0211'),
('KP1','Kapasitor','BM','2,0 UF'),
('WLK1','Klem Kabel','WING LOCK','NO 10'),
('WLK2','Klem Kabel','WING LOCK','NO 12');

INSERT INTO PENAWARAN_PRODUK VALUES
(1,'LH1',20000),(1,'LH2',25000),(2,'KS1',100000),(2,'KS2',150000),
(3,'KS1',125000),(3,'KS2',180000),(3,'KS3',200000),(3,'VS1',15000),
(3,'VT',6500),(3,'KP1',4000),(3,'WLK1',16100),(3,'WLK2',18000);

INSERT INTO PEMBELIAN (id_pembelian,id_supplier,no_nota,tgl_pesan)
VALUES (1,3,'001/JL/UTM/126','2026-12-01');

INSERT INTO DETAIL_PEMBELIAN VALUES (1,'VS1',20,15000),(1,'WLK1',10,16100);
