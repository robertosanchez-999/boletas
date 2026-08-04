SELECT FIRST 1 grado
FROM (
    SELECT
        CASE ppm.rcvegrado
            WHEN 10 THEN 1
            WHEN 11 THEN 2
            WHEN 12 THEN 3
            ELSE ppm.ogrado
        END AS grado
    FROM d1spromediosxmateria_p ppm
    WHERE UPPER(TRIM(ppm.ocurp)) = __CURP__
      AND UPPER(TRIM(ppm.oclave)) = __CCT__
      AND ppm.istatus != 'B'
      AND ppm.omodalidad != 'SN'
      AND ppm.rcvegrado IN (10, 11, 12)
    UNION
    SELECT prom.ogrado AS grado
    FROM d1SecEspecial prom
    WHERE UPPER(TRIM(prom.ocurp)) = __CURP__
      AND UPPER(TRIM(prom.oclavect)) = __CCT__
      AND prom.istatus != 'B'
      AND prom.omodalidad = 'DML'
) AS det
ORDER BY grado DESC
