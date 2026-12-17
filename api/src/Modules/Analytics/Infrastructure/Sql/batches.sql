-- Партии и их остаток на конец периода (:to). Списания после этой даты не учитываются.
SELECT
    r.id, r.received_on, r.product_id, p.name AS product, r.quantity, r.unit_cost,
    (r.quantity - COALESCE(used.quantity, 0))::BIGINT                 AS remaining,
    ((r.quantity - COALESCE(used.quantity, 0)) * r.unit_cost)::BIGINT AS remaining_cost
FROM receipts r
JOIN products p ON p.id = r.product_id
LEFT JOIN (
    SELECT a.receipt_id, SUM(a.quantity) AS quantity
    FROM fifo_allocations a
    JOIN sales s ON s.id = a.sale_id
    WHERE CAST(:to AS DATE) IS NULL OR s.sold_on <= CAST(:to AS DATE)
    GROUP BY a.receipt_id
) used ON used.receipt_id = r.id
WHERE (CAST(:from AS DATE) IS NULL OR r.received_on >= CAST(:from AS DATE))
  AND (CAST(:to AS DATE) IS NULL OR r.received_on <= CAST(:to AS DATE))
ORDER BY r.received_on, r.id
