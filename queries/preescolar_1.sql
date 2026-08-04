SELECT  
    pb.oclavect||'_'||pb.ogrado||'_'||'25'||url.ocode AS nombrearchivo,  
    pb.opaterno||' '||pb.omaterno||' '||pb.onombre AS nombrealumno, 
    pb.ocurp AS CURP,
    pb.opaterno, pb.omaterno, pb.onombre,
    pb.onombrect, pb.ogrupo, pb.oturno, pb.oclavect, pb.ogrado,
    pa.ocalmat1b1,  pa.ocalmat2b1, pa.ocalmat3b1,  pa.ocalmat4b1,  pa.ocalmat5b1, pa.ocalmat6b1, 
    pa.ocalmat1b2, pa.ocalmat2b2, pa.ocalmat3b2, pa.ocalmat4b2, pa.ocalmat5b2, pa.ocalmat6b2, 
    pa.ocalmat1b3, pa.ocalmat2b3, pa.ocalmat3b3, pa.ocalmat4b3, pa.ocalmat5b3, pa.ocalmat6b3,
    pb.onomdir, pb.onomdocente,
    'BF1525'||lpad((ofolioboleta),7,'0') AS ofolioboleta, 
    pb.oasistencias, pb.oexpedicion, pb.olengua, 
    lenguaInd.odescripcion, oautoridadedu, ocertautoedu, osello,
    'Autoridad Educativa:' AS etiqueta_autoridad_educativa,
    'AutoEduca' AS AutoEduca,
    '16/07/2025.' etiquetafecha,
    'No. Certificado Autoridad Educativa:' AS etiqueta_certificado,
    'No.certAutorEdu' AS NoCertAutorEdu,
    'Sello digital autoridad educativa:' AS etiqueta_sello,
    'SelloDig' AS SelloDig,
    'Lugar y fecha de expedición:' AS etiqueta_lugar_fecha,
    'LugyFechExp' AS LugyFechExp,
    '16/07/2025.' AS etiqueta_FECHA	
FROM  d1preboleta pb, d1url_ct url, d1preacreditacion pa
LEFT JOIN (
    SELECT car.odescripcion, alucar.rcvealumno
    FROM d1caracteristicaalumno alucar, d1caracteristicadetalle car
    WHERE car.kcveserialcardetalle = alucar.rcvecaracteristica
      AND car.rcvecarpersona = 1
      AND car.istatus != 'B'
      AND alucar.istatus  != 'B'
      AND oorden = 1 
) lenguaInd ON lenguaInd.rcvealumno = pa.rcvealumno
WHERE pa.rcvealumno = pb.rcvealumno
  AND pa.rcvealumno NOT IN (
      SELECT DISTINCT rcvealumno 
      FROM d1prerevocaciongrado 
      WHERE istatus != 'B'
  )
  AND pa.istatus != 'B'
  AND pb.istatus != 'B'
  AND pb.rcvect = url.rcvect
  AND pb.ogrado = 1
ORDER BY pb.oclavect ASC, pb.ogrado ASC, pb.ogrupo ASC, pb.opaterno ASC, pb.omaterno ASC, pb.onombre ASC
