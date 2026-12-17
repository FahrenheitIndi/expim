-- Главный отчёт: итог, разрезы по товарам, по площадкам и по их сочетаниям
-- за один проход. GROUPING() показывает, к какому разрезу относится строка.
SELECT
    GROUPING(o.product_id)  = 0                                   AS by_product,
    GROUPING(o.marketplace) = 0                                   AS by_marketplace,
    o.product_id,
    CASE WHEN GROUPING(o.product_id) = 0 THEN MAX(p.name) END     AS product,
    o.marketplace,
    COALESCE(SUM(o.quantity) FILTER (WHERE o.kind = 'revenue'), 0)::BIGINT     AS units,
    COALESCE(SUM(o.amount)  FILTER (WHERE o.kind = 'revenue'), 0)::BIGINT      AS revenue,
    COALESCE(-SUM(o.amount) FILTER (WHERE o.kind = 'cogs'), 0)::BIGINT         AS cogs,
    COALESCE(-SUM(o.amount) FILTER (WHERE o.kind = 'commission'), 0)::BIGINT   AS commission,
    COALESCE(-SUM(o.amount) FILTER (WHERE o.kind = 'logistics'), 0)::BIGINT    AS logistics,
    COALESCE(-SUM(o.amount) FILTER (WHERE o.kind = 'advertising'), 0)::BIGINT  AS advertising,
    COALESCE(-SUM(o.amount) FILTER (WHERE o.kind NOT IN ('revenue', 'cogs')), 0)::BIGINT AS expenses,
    COALESCE(SUM(o.amount), 0)::BIGINT                                         AS profit,
    ROUND(100 * SUM(o.amount)
        / NULLIF(SUM(o.amount) FILTER (WHERE o.kind = 'revenue'), 0), 1)::FLOAT8 AS margin,
    -- Проданные единицы, для которых не нашлось партии: прибыль по ним завышена
    (COALESCE(SUM(o.quantity) FILTER (WHERE o.kind = 'revenue'), 0)
        - COALESCE(SUM(o.quantity) FILTER (WHERE o.kind = 'cogs'), 0))::BIGINT AS uncosted_units
FROM financial_operations o
JOIN products p ON p.id = o.product_id
WHERE (CAST(:from AS DATE) IS NULL OR o.occurred_on >= CAST(:from AS DATE))
  AND (CAST(:to AS DATE) IS NULL OR o.occurred_on <= CAST(:to AS DATE))
GROUP BY GROUPING SETS ((), (o.product_id), (o.marketplace), (o.product_id, o.marketplace))
ORDER BY profit DESC
