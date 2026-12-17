-- Деньги хранятся в копейках (BIGINT), даты операций без времени.

-- ===== Catalog =====
CREATE TABLE products (
    id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    sku        TEXT NOT NULL UNIQUE,
    name       TEXT NOT NULL
);

CREATE TABLE marketplaces (
    code TEXT PRIMARY KEY,
    name TEXT NOT NULL
);

-- Один товар: разные идентификаторы на разных площадках
CREATE TABLE product_listings (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    product_id  BIGINT NOT NULL REFERENCES products (id),
    marketplace TEXT   NOT NULL REFERENCES marketplaces (code),
    external_id TEXT   NOT NULL,
    UNIQUE (marketplace, external_id)
);

-- ===== Inventory =====
-- Каждое поступление является отдельной партией со своей ценой
CREATE TABLE receipts (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    product_id  BIGINT  NOT NULL REFERENCES products (id),
    received_on DATE    NOT NULL,
    quantity    INTEGER NOT NULL CHECK (quantity > 0),
    unit_cost   BIGINT  NOT NULL CHECK (unit_cost >= 0),
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX receipts_fifo_idx ON receipts (product_id, received_on, id);

-- ===== Sales =====
CREATE TABLE sales (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    product_id  BIGINT  NOT NULL REFERENCES products (id),
    marketplace TEXT    NOT NULL REFERENCES marketplaces (code),
    external_id TEXT,                       -- NULL у ручного ввода
    source      TEXT    NOT NULL CHECK (source IN ('demo', 'manual', 'import')),
    sold_on     DATE    NOT NULL,
    quantity    INTEGER NOT NULL CHECK (quantity > 0),
    unit_price  BIGINT  NOT NULL CHECK (unit_price >= 0),
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (marketplace, external_id)       -- защита от повторной загрузки
);
CREATE INDEX sales_fifo_idx ON sales (product_id, sold_on, id);
CREATE INDEX sales_period_idx ON sales (sold_on);

CREATE TABLE sale_expenses (
    sale_id BIGINT NOT NULL REFERENCES sales (id) ON DELETE CASCADE,
    kind    TEXT   NOT NULL CHECK (kind IN ('commission', 'logistics', 'advertising')),
    amount  BIGINT NOT NULL CHECK (amount >= 0),
    PRIMARY KEY (sale_id, kind)
);

-- Заложено в схему, прототип возвраты пока не обрабатывает
CREATE TABLE sale_returns (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    sale_id       BIGINT  NOT NULL REFERENCES sales (id),
    external_id   TEXT UNIQUE,
    returned_on   DATE    NOT NULL,
    quantity      INTEGER NOT NULL CHECK (quantity > 0),
    refund_amount BIGINT  NOT NULL CHECK (refund_amount >= 0),
    is_resellable BOOLEAN NOT NULL         -- вернулся на склад или списан
);

-- Результат FIFO: какая продажа из какой партии списана. Производные данные,
-- их всегда можно пересчитать из receipts и sales.
CREATE TABLE fifo_allocations (
    sale_id    BIGINT  NOT NULL REFERENCES sales (id) ON DELETE CASCADE,
    receipt_id BIGINT  NOT NULL REFERENCES receipts (id),
    quantity   INTEGER NOT NULL CHECK (quantity > 0),
    unit_cost  BIGINT  NOT NULL,
    PRIMARY KEY (sale_id, receipt_id)
);
CREATE INDEX fifo_allocations_receipt_idx ON fifo_allocations (receipt_id);

-- ===== Marketplace =====
CREATE TABLE import_runs (
    id             BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    marketplace    TEXT NOT NULL REFERENCES marketplaces (code),
    status         TEXT NOT NULL DEFAULT 'running'
                   CHECK (status IN ('running', 'completed', 'incomplete', 'failed')),
    expected_count INTEGER,                 -- сколько операций заявила площадка
    error          TEXT,
    started_at     TIMESTAMPTZ NOT NULL DEFAULT now(),
    finished_at    TIMESTAMPTZ
);

-- Сырые ответы: можно перечитать историю без повторного запроса к площадке
CREATE TABLE import_pages (
    import_run_id BIGINT  NOT NULL REFERENCES import_runs (id) ON DELETE CASCADE,
    page          INTEGER NOT NULL,
    payload       JSONB   NOT NULL,
    created_count   INTEGER NOT NULL DEFAULT 0,
    updated_count   INTEGER NOT NULL DEFAULT 0,
    unchanged_count INTEGER NOT NULL DEFAULT 0,
    unmatched_count INTEGER NOT NULL DEFAULT 0, -- товар не найден в product_listings
    applied_at    TIMESTAMPTZ,
    PRIMARY KEY (import_run_id, page)
);

-- ===== Analytics =====
-- Единый источник всех финансовых показателей. Показатель = SUM(amount),
-- детализация = те же строки, поэтому они не могут разойтись.
CREATE VIEW financial_operations AS
SELECT s.id AS sale_id, s.sold_on AS occurred_on, s.product_id, s.marketplace,
       'revenue' AS kind, s.quantity, s.unit_price AS unit_amount,
       s.quantity * s.unit_price AS amount, NULL::BIGINT AS receipt_id
FROM sales s
UNION ALL
SELECT s.id, s.sold_on, s.product_id, s.marketplace,
       'cogs', a.quantity, a.unit_cost, -(a.quantity * a.unit_cost), a.receipt_id
FROM fifo_allocations a
JOIN sales s ON s.id = a.sale_id
UNION ALL
SELECT s.id, s.sold_on, s.product_id, s.marketplace,
       e.kind, NULL, NULL, -e.amount, NULL
FROM sale_expenses e
JOIN sales s ON s.id = e.sale_id
WHERE e.amount > 0;
