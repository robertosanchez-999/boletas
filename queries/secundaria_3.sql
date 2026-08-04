SELECT
  pa.oclavect||'_'||pa.ogrado||'_'||'25'||url.ocode AS nombrearchivo, 
  pa.rcvealumno AS folioboleta, 
  prom.opaterno AS PATERNO,
  prom.omaterno AS MATERNO, 
  prom.onombre AS NOMBRE, 
  prom.ocurp AS CURP, 
  prom.onombre_ct, 
  pa.ogrupo, 
  prom.oturno AS rcveturno, 
  prom.oclave,
  pa.ocalmat1b1, pa.ocalmat2b1, pa.ocalmat3b1, pa.ocalmat4b1, pa.ocalmat5b1, pa.ocalmat6b1, pa.ocalmat7b1, pa.ocalmat8b1, pa.ocalmat9b1, pa.ocalmat10b1,
  pa.ocalmat1b2, pa.ocalmat2b2, pa.ocalmat3b2, pa.ocalmat4b2, pa.ocalmat5b2, pa.ocalmat6b2, pa.ocalmat7b2, pa.ocalmat8b2, pa.ocalmat9b2, pa.ocalmat10b2,  
  pa.ocalmat1b3, pa.ocalmat2b3, pa.ocalmat3b3, pa.ocalmat4b3, pa.ocalmat5b3, pa.ocalmat6b3, pa.ocalmat7b3, pa.ocalmat8b3, pa.ocalmat9b3, pa.ocalmat10b3,
  prom.oprommat1 ,prom.oprommat2, prom.oprommat3, prom.oprommat4 , prom.oprommat5, prom.oprommat6 , prom.oprommat7, prom.oprommat8, prom.oprommat9 , prom.oprommat10,
  prom.promediobol, prom.oartes, prom.olengua, lenguaInd.odescripcion, 
  prom.oasistencias, prom.ofolioboleta, prom.opromediogrado,  prom.onomdir,
  prom.oexpedicion, prom.omodalidad, prom.oautoridadedu, prom.ocertautoedu,
  tec.oenfasis AS enfasis, tec.oclave AS clave_tecnologia,
  CASE 
    WHEN prom.opromediocertificado = 10.0 THEN '10' 
    ELSE CAST(prom.opromediocertificado AS VARCHAR(3))  
  END AS opromediocertificado,
  'Autoridad Educativa:' AS etiqueta_autoridad,
  'AutoEduca' AS autoridad_educativa,
  'No. Certificado Autoridad Educativa:' AS etiqueta_cert_autoridad,
  'No.certAutorEdu' AS certificado_autoridad,
  'Sello digital autoridad educativa:' AS etiqueta_sello,
  'SelloDig' AS sello_digital,
  'Lugar y fecha de expedición:' AS etiqueta_lugar_fecha,
  'LugyFechExp' AS lugar_fecha_expedicion,
  '16/07/2025.' AS etiquetafecha,
  -- osello es TEXT/BLOB: debe ir al FINAL del SELECT. Si va antes, el driver ODBC de
  -- Informix devuelve vacías las columnas siguientes (p. ej. tec.oenfasis / clave_tecnologia).
  prom.osello
FROM d1url_ct url
JOIN (
  SELECT 
    ppm.rcvealumno, ppm.rcvect, ppm.oprommat1, ppm.oprommat2, ppm.oprommat3, ppm.oprommat4, ppm.oprommat5,
    ppm.oprommat6, ppm.oprommat7, ppm.oprommat8, ppm.oprommat9, ppm.oprommat10,
    ppm.opromediogrado, ppm.olengua, ppm.oexpedicion, ppm.oartes,
    ppm.ostatus, ppm.ostatuspromgdo, ppm.oasistencias, ppm.ogrupo, ppm.ogrado,
    'BF1525'||LPAD(ppm.ofolioboleta, 7, '0') AS ofolioboleta,
    ppm.onomdir, ppm.opaterno, ppm.omaterno, ppm.onombre, ppm.ocurp, ppm.promediobol,
    ppm.oclave, ppm.onombre_ct, ppm.oturno, ppm.omodalidad,
    pcert.opromediocertificado,
    ppm.oautoridadedu, ppm.ocertautoedu, ppm.osello
  FROM d1spromediosxmateria_p ppm
  LEFT JOIN d1spromedio_certificado_p pcert ON pcert.rcvealumno = ppm.rcvealumno
  WHERE ppm.rcvegrado = 12
) prom ON prom.rcvect = url.rcvect
JOIN d1secacreditacion pa ON pa.rcvealumno = prom.rcvealumno
LEFT JOIN (
  SELECT car.odescripcion, alucar.rcvealumno
  FROM d1caracteristicaalumno alucar
  JOIN d1caracteristicadetalle car 
    ON car.kcveserialcardetalle = alucar.rcvecaracteristica
  WHERE car.rcvecarpersona = 1
    AND car.istatus != 'B'
    AND alucar.istatus != 'B'
    AND oorden = 1
) lenguaInd ON lenguaInd.rcvealumno = prom.rcvealumno
LEFT JOIN (
  SELECT tec.rcvealumno, matt.onombre, matt.oenfasis, matt.oclave
  FROM d1salum_tecnologia tec
  JOIN d1cttecnologia matt 
    ON tec.rcvetecnologia = matt.kcvetecnologia
  WHERE tec.istatus != 'B'
    AND matt.istatus != 'B'
) tec ON tec.rcvealumno = prom.rcvealumno
WHERE pa.ogrado = 3
  AND pa.istatus != 'B'
  AND prom.omodalidad != ('SN')
ORDER BY prom.oclave ASC, prom.oturno ASC, prom.ogrado ASC, prom.ogrupo ASC, prom.opaterno ASC, prom.omaterno ASC, prom.onombre ASC
