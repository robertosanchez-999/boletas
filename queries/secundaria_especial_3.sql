SELECT
    prom.oclavect || '_' || prom.ogrado || '_' || '26' || url.ocode AS nombrearchivo,
    prom.rcvealumno,
    prom.opaterno AS PATERNO,
    prom.omaterno AS MATERNO,
    prom.onombre AS NOMBRE,
    prom.ocurp AS CURP,
    prom.onombrect AS onombre_ct,
    prom.ogrupo,
    prom.oturno AS rcveturno,
    prom.oclavect AS oclave,
    prom.calmat1per1, prom.calmat2per1, prom.calmat3per1, prom.calmat4per1, prom.calmat5per1,
    prom.calmat6per1, prom.calmat7per1, prom.calmat8per1, prom.calmat9per1, prom.calmat10per1,
    prom.calmat1per2, prom.calmat2per2, prom.calmat3per2, prom.calmat4per2, prom.calmat5per2,
    prom.calmat6per2, prom.calmat7per2, prom.calmat8per2, prom.calmat9per2, prom.calmat10per2,
    prom.calmat1per3, prom.calmat2per3, prom.calmat3per3, prom.calmat4per3, prom.calmat5per3,
    prom.calmat6per3, prom.calmat7per3, prom.calmat8per3, prom.calmat9per3, prom.calmat10per3,
    prom.oprommat1, prom.oprommat2, prom.oprommat3, prom.oprommat4, prom.oprommat5,
    prom.oprommat6, prom.oprommat7, prom.oprommat8, prom.oprommat9, prom.oprommat10,
    'BF1526' || LPAD(prom.ofolioboleta, 7, '0') AS ofolioboleta,
    prom.opromediogrado,
    prom.oasistencias,
    prom.oexpedicion,
    prom.omodalidad,
    'Autoridad Educativa:' AS etiqueta_autoridad_educativa,
    'AutoEduca' AS AutoEduca,
    '15/07/2026.' AS etiquetafecha,
    'No. Certificado Autoridad Educativa:' AS etiqueta_certificado,
    'No.certAutorEdu' AS NoCertAutorEdu,
    'Sello digital autoridad educativa:' AS etiqueta_sello,
    'SelloDig' AS SelloDig,
    'Lugar y fecha de expedición:' AS etiqueta_lugar_fecha,
    'LugyFechExp' AS LugyFechExp,
    prom.oautoridadedu,
    prom.ocertautoedu,
    prom.osello
FROM d1SecEspecial prom
JOIN d1url_ct url ON prom.rcvect = url.rcvect
WHERE prom.istatus != 'B'
  AND prom.ogrado = 3
  AND prom.omodalidad = 'DML'
ORDER BY
    prom.oclavect ASC,
    prom.oturno ASC,
    prom.ogrado ASC,
    prom.ogrupo ASC,
    prom.opaterno ASC,
    prom.omaterno ASC,
    prom.onombre ASC
