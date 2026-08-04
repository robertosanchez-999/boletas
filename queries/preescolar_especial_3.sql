SELECT
    pe.oclavect || '_' || pe.ogrado || '_' || '25' || url.ocode AS nombrearchivo,
    pe.opaterno || ' ' || pe.omaterno || ' ' || pe.onombre AS nombrealumno,
    pe.ocurp AS CURP,
    pe.opaterno,
    pe.omaterno,
    pe.onombre,
    pe.onombrect,
    pe.ogrupo,
    pe.oturno,
    pe.oclavect,
    pe.ogrado,
    pe.calmat1per1, pe.calmat2per1, pe.calmat3per1, pe.calmat4per1,
    pe.calmat1per2, pe.calmat2per2, pe.calmat3per2, pe.calmat4per2,
    pe.calmat1per3, pe.calmat2per3, pe.calmat3per3, pe.calmat4per3,
    pe.onombrect AS onomdir,
    pe.onombrect AS onomdocente,
    'BF1525' || LPAD(pe.ofolioboleta, 7, '0') AS ofolioboleta,
    pe.oasistencias,
    pe.oexpedicion,
    pe.olengua,
    lenguaInd.odescripcion,
    pe.oautoridadedu,
    pe.ocertautoedu,
    pe.osello,
    'Autoridad Educativa:' AS etiqueta_autoridad_educativa,
    'AutoEduca' AS AutoEduca,
    '16/07/2025.' AS etiquetafecha,
    'No. Certificado Autoridad Educativa:' AS etiqueta_certificado,
    'No.certAutorEdu' AS NoCertAutorEdu,
    'Sello digital autoridad educativa:' AS etiqueta_sello,
    'SelloDig' AS SelloDig,
    'Lugar y fecha de expedición:' AS etiqueta_lugar_fecha,
    'LugyFechExp' AS LugyFechExp,
    '16/07/2025.' AS etiqueta_FECHA
FROM d1preEspecial pe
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
  AND pe.ogrado = 3
ORDER BY
    pe.oclavect ASC,
    pe.ogrado ASC,
    pe.ogrupo ASC,
    pe.opaterno ASC,
    pe.omaterno ASC,
    pe.onombre ASC
