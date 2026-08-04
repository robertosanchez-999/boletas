SELECT FIRST 1 grado
FROM (
    SELECT pb.ogrado AS grado
    FROM d1preboleta pb
    WHERE UPPER(TRIM(pb.ocurp)) = __CURP__
      AND UPPER(TRIM(pb.oclavect)) = __CCT__
      AND pb.istatus != 'B'
    UNION
    SELECT pe.ogrado AS grado
    FROM d1preEspecial pe
    WHERE UPPER(TRIM(pe.ocurp)) = __CURP__
      AND UPPER(TRIM(pe.oclavect)) = __CCT__
      AND pe.istatus != 'B'
) AS det
ORDER BY grado DESC
