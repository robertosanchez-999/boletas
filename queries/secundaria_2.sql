SELECT 
       pa.oclavect||'_'||pa.ogrado||'_'||'25'||url.ocode nombrearchivo,
       pa.rcvealumno folioboleta, prom.opaterno PATERNO,
       prom.omaterno MATERNO, prom.onombre NOMBRE, prom.ocurp AS CURP,
       prom.onombre_ct, pa.ogrupo, prom.oturno AS rcveturno, prom.oclave,
       pa.ocalmat1b1, pa.ocalmat2b1, pa.ocalmat3b1, pa.ocalmat4b1, pa.ocalmat5b1, pa.ocalmat6b1,
       pa.ocalmat7b1, pa.ocalmat8b1, pa.ocalmat9b1, pa.ocalmat10b1,
       pa.ocalmat1b2, pa.ocalmat2b2, pa.ocalmat3b2, pa.ocalmat4b2, pa.ocalmat5b2, pa.ocalmat6b2,
       pa.ocalmat7b2, pa.ocalmat8b2, pa.ocalmat9b2, pa.ocalmat10b2,
       pa.ocalmat1b3, pa.ocalmat2b3, pa.ocalmat3b3, pa.ocalmat4b3, pa.ocalmat5b3, pa.ocalmat6b3,
       pa.ocalmat7b3, pa.ocalmat8b3, pa.ocalmat9b3, pa.ocalmat10b3,
       oprommat1, oprommat2, oprommat3, oprommat4, oprommat5, oprommat6,
       oprommat7, oprommat8, oprommat9, oprommat10,
       promediobol, prom.oartes, prom.olengua, lenguaInd.odescripcion,
       prom.oasistencias, prom.ofolioboleta, prom.opromediogrado, prom.onomdir,
       prom.oexpedicion, prom.omodalidad, tec.oenfasis AS enfasis,
       tec.oclave AS clave_tecnologia,
       CASE 
         WHEN prom.opromediocertificado = 10.0 THEN 10 
         ELSE prom.opromediocertificado 
       END AS opromediocertificado,
       prom.oautoridadedu, prom.ocertautoedu,
       prom.etiqueta_autoridad_educativa, prom.AutoEduca, prom.etiqueta_certificado, prom.NoCertAutorEdu,
       prom.etiqueta_sello, prom.SelloDig, prom.etiqueta_lugar_fecha, prom.LugyFechExp, prom.etiquetafecha,
       -- osello es TEXT/BLOB: debe ir al FINAL del SELECT (si no, ODBC Informix vacía las columnas siguientes).
       prom.osello
FROM d1url_ct url,
     d1secacreditacion pa,
     (
        SELECT oprommat1, oprommat2, oprommat3, oprommat4, oprommat5,
               oprommat6, oprommat7, oprommat8, oprommat9, oprommat10,
               opromediogrado, olengua, oexpedicion, oartes,
               ostatus, ostatuspromgdo, rcvealumno, oasistencias,
               ofolioboleta, onomdir, opaterno, omaterno, onombre, ocurp,
               oclave, onombre_ct, oturno, omodalidad, rcvect, ogrupo, rcvegrado,
               opromediocertificado, promediobol,
               oautoridadedu, ocertautoedu, osello,
               'Autoridad Educativa:' AS etiqueta_autoridad_educativa,
               'AutoEduca' AS AutoEduca,
               'No. Certificado Autoridad Educativa:' AS etiqueta_certificado,
               'No.certAutorEdu' AS NoCertAutorEdu,
               'Sello digital autoridad educativa:' AS etiqueta_sello,
               'SelloDig' AS SelloDig,
               'Lugar y fecha de expedición:' AS etiqueta_lugar_fecha,
               'LugyFechExp' AS LugyFechExp,
               '16/07/2025.' AS etiquetafecha
        FROM (
            SELECT oprommat1, oprommat2, oprommat3, oprommat4,
                   oprommat5, oprommat6, oprommat7, oprommat8,
                   oprommat9, oprommat10, ppm.ostatus, opromediogrado,
                   ostatuspromgdo, ppm.rcvealumno, oasistencias, olengua,
                   oexpedicion, oartes, 'BF1525'||lpad((ofolioboleta),7,'0') AS ofolioboleta,
                   onomdir, opaterno, omaterno, onombre, ocurp, promediobol,
                   oclave, onombre_ct, oturno, omodalidad, ppm.rcvect,
                   ppm.ogrupo, rcvegrado, pcert.opromediocertificado,
                   ppm.oautoridadedu, ppm.ocertautoedu, ppm.osello
            FROM d1spromediosxmateria_p ppm
            LEFT JOIN d1spromedio_certificado_p pcert ON pcert.rcvealumno = ppm.rcvealumno
            WHERE ppm.rcvegrado = 11
              AND ppm.istatus != 'B'
        ) a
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
LEFT JOIN (
    SELECT tec.rcvealumno, matt.onombre, matt.oenfasis, matt.oclave
    FROM d1salum_tecnologia tec, d1cttecnologia matt
    WHERE tec.rcvetecnologia = matt.kcvetecnologia
      AND tec.istatus != 'B'
      AND matt.istatus != 'B'
) tec ON tec.rcvealumno = prom.rcvealumno
WHERE prom.rcvect = url.rcvect
  AND pa.ogrado = 2
  AND pa.rcvealumno = prom.rcvealumno
  AND pa.istatus != 'B'
  AND prom.omodalidad != ('SN')
ORDER BY prom.oclave ASC, prom.oturno ASC, prom.rcvegrado ASC, prom.ogrupo ASC, prom.opaterno ASC, prom.omaterno ASC, prom.onombre ASC
