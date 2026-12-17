SELECT
    s.id, s.sold_on, s.product_id, p.name AS product, s.marketplace, s.source, s.quantity, s.unit_price,
    SUM(o.amount) FILTER (WHERE o.kind = 'revenue')::BIGINT                              AS revenue,
    COALESCE(-SUM(o.amount) FILTER (WHERE o.kind = 'cogs'), 0)::BIGINT                   AS cogs,
    COALESCE(-SUM(o.amount) FILTER (WHERE o.kind NOT IN ('revenue', 'cogs')), 0)::BIGINT AS expenses,
    SUM(o.amount)::BIGINT                                                                AS profit,
    (s.quantity - COALESCE(SUM(o.quantity) FILTER (WHERE o.kind = 'cogs'), 0))::BIGINT   AS uncosted_units
FROM sales s
JOIN financial_operations o ON o.sale_id = s.id
JOIN products p ON p.id = s.product_id
WHERE (CAST(:from AS DATE) IS NULL OR s.sold_on >= CAST(:from AS DATE))
  AND (CAST(:to AS DATE) IS NULL OR s.sold_on <= CAST(:to AS DATE))
GROUP BY s.id, p.name
ORDER BY s.sold_on, s.id
