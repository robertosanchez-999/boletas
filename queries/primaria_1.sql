SELECT prom.oclave||'_'||prom.ogrado||'_'||'25'||url.ocode nombrearchivo,
       prom.opaterno PATERNO, prom.omaterno MATERNO, prom.onombre NOMBRE, prom.ocurp AS CURP,
       prom.onombre_ct, prom.ogrupo, prom.oturno AS rcveturno, prom.oclave, olengua,
       pa.ocalmat1b1, pa.ocalmat2b1, pa.ocalmat3b1, pa.ocalmat4b1,   
       pa.ocalmat1b2, pa.ocalmat2b2, pa.ocalmat3b2, pa.ocalmat4b2, 
       pa.ocalmat1b3, pa.ocalmat2b3, pa.ocalmat3b3, pa.ocalmat4b3, 
       oprommat1, oprommat2, oprommat3, oprommat4,
       prom.oasistencias, lenguaInd.odescripcion,
       pa.oobservacioncf1p1, pa.oobservacioncf1p2, pa.oobservacioncf1p3,
       pa.oobservacioncf2p1, pa.oobservacioncf2p2, pa.oobservacioncf2p3,
       pa.oobservacioncf3p1, pa.oobservacioncf3p2, pa.oobservacioncf3p3,
       pa.oobservacioncf4p1, pa.oobservacioncf4p2, pa.oobservacioncf4p3,
       prom.ofolioboleta, prom.opromediogrado, prom.onomdir, prom.oexpedicion,
       prom.onomdocente, prom.promovido1, prom.promovido2, prom.omodalidad,
       prom.oautoridadedu,
       prom.ocertautoedu,
       prom.osello,
       prom.etiqueta_autoridad_educativa,
       prom.AutoEduca,
       prom.etiqueta_certificado,
       prom.NoCertAutorEdu,
       prom.etiqueta_sello,
       prom.SelloDig,
       prom.etiqueta_lugar_fecha,
       prom.LugyFechExp
FROM d1url_ct url, d1priacreditacion pa,
    (
        SELECT oprommat1, oprommat2, oprommat3, oprommat4,
               ppm.ostatus, opromediogrado,
               ostatuspromgdo, ppm.rcvealumno, ppm.ogrupo, ogrado,
               oasistencias, 'BF1525'||lpad((ofolioboleta),7,'0') AS ofolioboleta,
               olengua, oexpedicion,
               onomdir, onomdocente, opaterno, omaterno, onombre, ocurp, oclave,
               onombre_ct, oturno, omodalidad, ppm.rcvect,
               oautoridadedu,
               ocertautoedu,
               osello,
               CASE WHEN opromovido = 't' THEN 'X' ELSE ' ' END promovido1,
               CASE WHEN opromovido = 'f' THEN 'X' ELSE ' ' END promovido2,
               'Autoridad Educativa:' AS etiqueta_autoridad_educativa,
               'AutoEduca' AS AutoEduca,
               'No. Certificado Autoridad Educativa:' AS etiqueta_certificado,
               'No.certAutorEdu' AS NoCertAutorEdu,
               'Sello digital autoridad educativa:' AS etiqueta_sello,
               'SelloDig' AS SelloDig,
               'Lugar y fecha de expedición:' AS etiqueta_lugar_fecha,
               'LugyFechExp' AS LugyFechExp
        FROM d1ppromediosxmateria_p ppm
        WHERE ppm.istatus != 'B'
    ) prom
LEFT JOIN (
    SELECT car.odescripcion, alucar.rcvealumno
    FROM d1caracteristicaalumno alucar, d1caracteristicadetalle car
    WHERE car.kcveserialcardetalle = alucar.rcvecaracteristica
      AND car.rcvecarpersona = 1
      AND car.istatus != 'B'
      AND alucar.istatus != 'B'
      AND oorden = 1
) lenguaInd ON lenguaInd.rcvealumno = prom.rcvealumno
WHERE prom.rcvect = url.rcvect
  AND pa.rcvealumno = prom.rcvealumno
  AND prom.ogrado = 1
  AND (prom.omodalidad = ('PR') OR prom.omodalidad = ('PB'))
  AND pa.istatus != 'B'
ORDER BY prom.oclave ASC, prom.ogrado ASC, prom.ogrupo ASC, prom.opaterno ASC, prom.omaterno ASC, prom.onombre ASC
