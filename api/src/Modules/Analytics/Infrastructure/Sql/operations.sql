-- Детализация показателя: те же строки, из которых сложена его сумма
SELECT
    o.sale_id, o.occurred_on, o.product_id, p.name AS product, o.marketplace, o.kind,
    o.quantity, o.unit_amount, o.amount, o.receipt_id, r.received_on
FROM financial_operations o
JOIN products p ON p.id = o.product_id
LEFT JOIN receipts r ON r.id = o.receipt_id
WHERE (CAST(:from AS DATE) IS NULL OR o.occurred_on >= CAST(:from AS DATE))
  AND (CAST(:to AS DATE) IS NULL OR o.occurred_on <= CAST(:to AS DATE))
  AND (CAST(:product AS BIGINT) IS NULL OR o.product_id = CAST(:product AS BIGINT))
  AND (CAST(:marketplace AS TEXT) IS NULL OR o.marketplace = CAST(:marketplace AS TEXT))
  AND o.kind = ANY (string_to_array(CAST(:kinds AS TEXT), ','))
ORDER BY o.occurred_on, o.sale_id,
         array_position(ARRAY['revenue', 'cogs', 'commission', 'logistics', 'advertising'], o.kind), o.receipt_id
