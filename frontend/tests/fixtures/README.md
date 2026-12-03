# Archivos sintéticos para E2E

`arboleaf-synthetic.pdf` se genera con `Tests\Support\ArboleafPdfFixture::pdf()` del backend, usando PHP GD. Contiene una imagen y valores de prueba escritos desde cero; no incluye capturas ni datos del informe personal del usuario. Se utiliza para probar Poppler, Tesseract, revisión e importación reales en el navegador.
