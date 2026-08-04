SELECT
    pe.oclavect || '_' || pe.ogrado || '_' || '26' || url.ocode AS nombrearchivo,
    pe.opaterno AS PATERNO,
    pe.omaterno AS MATERNO,
    pe.onombre AS NOMBRE,
    pe.ocurp AS CURP,
    pe.onombrect AS onombre_ct,
    pe.ogrupo,
    pe.oturno AS rcveturno,
    pe.oclavect AS oclave,
    pe.olengua,
    pe.calmat1per1, pe.calmat2per1, pe.calmat3per1, pe.calmat4per1,
    pe.cal1_obsp1, pe.cal2_obsp1, pe.cal3_obsp1, pe.cal4_obsp1,
    pe.calmat1per2, pe.calmat2per2, pe.calmat3per2, pe.calmat4per2,
    pe.cal1_obsp2, pe.cal2_obsp2, pe.cal3_obsp2, pe.cal4_obsp2,
    pe.calmat1per3, pe.calmat2per3, pe.calmat3per3, pe.calmat4per3,
    pe.cal1_obsp3, pe.cal2_obsp3, pe.cal3_obsp3, pe.cal4_obsp3,
    pe.oprommat1, pe.oprommat2, pe.oprommat3, pe.oprommat4,
    pe.oasistencias,
    lenguaInd.odescripcion,
    'BF1526' || LPAD(pe.ofolioboleta, 7, '0') AS ofolioboleta,
    pe.opromediogrado,
    pe.onomdir,
    pe.oexpedicion,
    pe.onomdocente,
    CASE WHEN pe.opromovido = 't' THEN 'X' ELSE ' ' END AS promovido1,
    CASE WHEN pe.opromovido = 'f' THEN 'X' ELSE ' ' END AS promovido2,
    pe.omodalidad,
    'Autoridad Educativa:' AS etiqueta_autoridad_educativa,
    'AutoEduca' AS AutoEduca,
    '15/07/2026.' AS etiquetafecha,
    'No. Certificado Autoridad Educativa:' AS etiqueta_certificado,
    'No.certAutorEdu' AS NoCertAutorEdu,
    'Sello digital autoridad educativa:' AS etiqueta_sello,
    'SelloDig' AS SelloDig,
    'Lugar y fecha de expedición:' AS etiqueta_lugar_fecha,
    'LugyFechExp' AS LugyFechExp,
    pe.oautoridadedu,
    pe.ocertautoedu,
    pe.osello
FROM d1priEspecial pe
JOIN d1url_ct url ON pe.rcvect = url.rcvect
LEFT JOIN (
    SELECT car.odescripcion, alucar.rcvealumno
    FROM d1caracteristicaalumno alucar
    JOIN d1caracteristicadetalle car
        ON car.kcveserialcardetalle = alucar.rcvecaracteristica
    WHERE car.rcvecarpersona = 1
      AND car.istatus != 'B'
      AND alucar.istatus != 'B'
) lenguaInd ON lenguaInd.rcvealumno = pe.rcvealumno
WHERE pe.istatus != 'B'
  AND pe.ogrado = 6
  AND pe.omodalidad = 'DML'
ORDER BY
    pe.oclavect ASC,
    pe.ogrado ASC,
    pe.ogrupo ASC,
    pe.opaterno ASC,
    pe.omaterno ASC,
    pe.onombre ASC
