SELECT FIRST 1 grado
FROM (
    SELECT ppm.ogrado AS grado
    FROM d1ppromediosxmateria_p ppm
    WHERE UPPER(TRIM(ppm.ocurp)) = __CURP__
      AND UPPER(TRIM(ppm.oclave)) = __CCT__
      AND ppm.istatus != 'B'
      AND ppm.omodalidad = 'PR'
    UNION
    SELECT pe.ogrado AS grado
    FROM d1priEspecial pe
    WHERE UPPER(TRIM(pe.ocurp)) = __CURP__
      AND UPPER(TRIM(pe.oclavect)) = __CCT__
      AND pe.istatus != 'B'
      AND pe.omodalidad = 'DML'
) AS det
ORDER BY grado DESC
