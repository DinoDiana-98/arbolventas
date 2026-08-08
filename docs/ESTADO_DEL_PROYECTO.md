# Estado del proyecto Inmosoft Web

**Fecha de corte:** 8 de agosto de 2026  
**Proyecto:** Migracion del Arbol de Ventas de Inmosoft a Laravel 13 y Filament 5  
**Estado general:** demo funcional avanzada, pendiente de integracion productiva  
**Alcance de este documento:** estado funcional, arquitectura, procedencia de reglas y trabajo pendiente. El resultado de las pruebas automatizadas queda expresamente fuera de este informe.

## 1. Resumen ejecutivo

El proyecto ya permite demostrar el proceso comercial principal de Inmosoft en una aplicacion web: consultar el arbol de ventas, localizar una distribucion inmobiliaria, revisar y cambiar su estado, registrar clientes, crear o editar una venta, calcular un financiamiento y emitir una representacion imprimible del comprobante o contrato.

La migracion no esta terminada como producto de produccion. En este momento los datos comerciales se leen y escriben principalmente en archivos JSON de demostracion. La base MariaDB esta configurada, pero todavia no contiene el modelo comercial definitivo para proyectos, distribuciones, clientes, vendedores, ventas, cuotas y contratos. Tampoco se dispone dentro de este repositorio del codigo C# original ni de las plantillas Word oficiales, por lo que la equivalencia con el Inmosoft de escritorio se conserva mediante las reglas traducidas y los comentarios de trazabilidad existentes en el codigo Laravel.

La valoracion actual es la siguiente:

| Dimension | Estado | Observacion |
|---|---|---|
| Experiencia visual y navegacion | Avanzada | El arbol y la pantalla de venta ya son utilizables como demostracion. |
| Flujo comercial | Avanzado | Consulta, separacion, venta, edicion y entrega estan modeladas. |
| Calculo financiero | Avanzado | Se trasladaron las principales reglas observadas en el escritorio C#. |
| Contratos y comprobantes | Parcial | Existe impresion HTML; faltan documentos oficiales y salida documental definitiva. |
| API de integracion | Parcial | Los controladores v1 existen, pero sus rutas aun no estan activas. |
| Persistencia | Demostracion | JSON local; falta implementar la fuente productiva. |
| Seguridad y auditoria | Inicial | Hay autenticacion de panel prevista para produccion, pero faltan roles y trazabilidad comercial. |
| Documentacion del producto | En progreso | Este documento inicia la documentacion propia del proyecto. |

## 2. Alcance funcional alcanzado

### 2.1. Arbol de ventas

La pagina principal permite:

- filtrar por proyecto, zona, bloque y nivel;
- alternar entre vistas del inventario;
- buscar una distribucion por codigo, nombre del cliente o documento;
- seleccionar una distribucion y consultar su informacion comercial y dimensional;
- editar cliente, documento, glosa y otros datos permitidos;
- cambiar el estado mediante un flujo de confirmacion;
- solicitar un motivo cuando la regla comercial lo exige;
- iniciar una venta desde una distribucion permitida;
- abrir la edicion de una venta existente;
- imprimir un comprobante o contrato segun el estado del inmueble.

La fuente de demostracion contiene 961 distribuciones, distribuidas entre Altavista, Alturas, Bosques, Mediterraneo y Pacifico. Incluye inventario en USD y un registro de referencia en PEN.

### 2.2. Estados de las distribuciones

Se definio un dominio cerrado de estados:

- Libre;
- CRM;
- Separado Empresa;
- Separado Cliente;
- Separado Web;
- Otros Usos;
- Vendido;
- Entregado.

El codigo centraliza las transiciones permitidas, la posibilidad de iniciar una venta, los estados que requieren motivo y los estados que deben mostrar informacion del cliente. Antes de pasar a produccion, esta matriz debe ser aprobada formalmente por el area comercial, especialmente el tratamiento del estado CRM y las posibilidades de liberar una separacion.

### 2.3. Clientes

Se implementaron busqueda, seleccion y alta de clientes. El formulario contempla:

- persona natural o juridica;
- DNI, RUC y otros documentos;
- nombres, apellidos o razon social;
- estado civil, nacionalidad y fecha de nacimiento;
- telefono, correo y direccion;
- departamento, provincia y distrito mediante ubigeo peruano;
- informacion laboral y economica basica.

Los nuevos clientes se guardan actualmente en una copia operativa JSON dentro de `storage/app/demostracion`.

### 2.4. Vendedores, titulares y cotitulares

La pantalla de venta permite buscar vendedores y clientes desde sus catalogos JSON. Tambien permite definir al titular principal y agregar cotitulares. Una venta ya registrada protege la identidad del titular: sus condiciones comerciales pueden editarse, pero el comprador no debe ser reemplazado desde ese flujo.

### 2.5. Registro y edicion de ventas

El flujo contempla:

- fecha de venta;
- cliente y documento;
- vendedor;
- titular y cotitulares;
- tipo de pago al contado o financiado;
- medio de pago y medio de compra;
- descuento;
- monto inicial;
- moneda de la distribucion;
- tipo de cambio informativo;
- numero de cuotas;
- tasa anual;
- gastos administrativos;
- tipo de interes;
- meses de gracia;
- cronograma y glosa comercial.

Al registrar una venta, la distribucion queda en estado Vendido, asociada al codigo de venta y al cliente. La glosa conserva un resumen legible de la operacion y las observaciones previas.

La venta al contado exige el pago completo del precio final. Una venta financiada exige un cronograma valido. Una distribucion en Separado Cliente se fuerza actualmente a pago al contado con medio de pago `Total acumulado`.

### 2.6. Contratos y comprobantes

Existen dos salidas diferenciadas:

- **Comprobante de distribucion:** puede generarse incluso cuando todavia no existe una venta. Refleja solamente la informacion disponible.
- **Contrato de venta:** requiere una venta y una distribucion en estado Vendido o Entregado.

El contrato distingue persona natural y persona juridica, contado y financiamiento, original y copia. Tambien conserva el mapeo de etiquetas empleadas por el sistema C# para una futura integracion documental.

La salida actual es una vista HTML preparada para imprimir desde el navegador. Todavia no reemplaza formalmente las plantillas Word de produccion ni constituye por si sola un documento legal aprobado.

### 2.7. API v1

Se crearon controladores para:

- listar distribuciones;
- consultar el detalle de una distribucion;
- exponer un resumen de la venta vinculada;
- simular un financiamiento sin guardar la operacion.

La infraestructura de Laravel ya esta preparada para cargar `routes/api.php`, pero las rutas de estos controladores no estan declaradas actualmente. Por tanto, el API existe a nivel de codigo, pero no esta disponible para consumidores externos.

## 3. Arquitectura actual

El codigo se organizo por modulos y capas:

- **Clientes:** busqueda, consulta, registro y repositorio.
- **Comercial:** vendedores y sus consultas.
- **Distribuciones:** inventario, estados, filtros, actualizacion y persistencia.
- **Ventas:** registro, edicion, consulta, parametros y calculo financiero.
- **Contratos:** configuracion y construccion de los datos del documento.
- **Filament:** interfaz del arbol y asistente de nueva venta.
- **Controladores HTTP:** impresion y futura API v1.

Las interfaces de repositorio separan la logica comercial de los archivos JSON. Esta decision permite reemplazar las implementaciones JSON por MariaDB o por servicios del sistema Inmosoft sin reescribir el flujo completo.

## 4. Fuentes de datos actuales

| Informacion | Fuente actual | Destino esperado |
|---|---|---|
| Distribuciones | `resources/datos/distribuciones.json`, copiado a `storage/app/demostracion` | MariaDB o API de inventario Inmosoft |
| Catalogos jerarquicos | `resources/datos/catalogos.json` | Tablas maestras o API |
| Clientes | plantilla JSON y copia operativa en `storage` | Maestro real de personas/clientes |
| Vendedores | `resources/datos/vendedores.json` | Usuarios o vendedores reales |
| Ventas | `storage/app/demostracion/ventas.json` | Base transaccional de ventas |
| Parametros financieros | `resources/datos/parametros-financieros.json` | Configuracion por proyecto en base de datos o API |
| Parametros de contrato | `resources/datos/parametros-contrato.json` | Configuracion legal y empresarial oficial |
| Ubigeo | `resources/datos/ubigeos-peru.json` | Puede conservarse como catalogo local o sincronizarse |

Los parametros financieros actuales son de demostracion: TEA de 8.5 %, tipo TEA, gastos administrativos en cero, cero meses de gracia y un maximo de 360 cuotas. Deben ser confirmados proyecto por proyecto antes de usarse comercialmente.

## 5. Procedencia de los calculos y reglas de Inmosoft

### 5.1. Fuente identificada

La implementacion Laravel declara que los calculos financieros fueron trasladados de las reglas visibles en **`FrmFichaRegistro.cs` del Inmosoft de escritorio**. Los nombres de referencia conservados son:

- `CalcularTem`;
- `CalcularCuota`;
- logica de meses de gracia;
- recalculo al finalizar la gracia;
- generacion mensual de fechas;
- ajuste de la ultima cuota;
- impresion desde `Imprimir()`;
- `ImprimirContatoVentaCONTADO()` e `ImprimirContatoVentaCREDITO()`;
- consulta de persona mediante `Persona_ListarxId`;
- consulta de separacion/distribucion mediante `ListarSeparacionxId`.

El codigo fuente C#, los proyectos `.csproj` y la solucion `.sln` no estan incluidos en este repositorio Laravel. Por ello, la procedencia indicada se basa en la traduccion ya implementada, los nombres de metodos conservados y los comentarios de compatibilidad. Antes de certificar una equivalencia exacta, se debe comparar esta implementacion con la version oficial del repositorio Inmosoft de escritorio.

### 5.2. Calculo del precio comercial

Estos calculos forman parte del flujo web de venta:

```text
precio_venta = redondear(precio_final_distribucion * (1 - descuento_porcentual / 100), 2)
importe_descuento = redondear(precio_final_distribucion - precio_venta, 2)
capital_a_financiar = maximo(0, precio_venta - monto_inicial)
```

El descuento se limita entre 0 % y 100 %. La moneda de la venta se mantiene igual a la moneda de la distribucion; el tipo de cambio se presenta como informacion complementaria y no convierte automaticamente el valor contractual.

### 5.3. Conversion de TEA a TEM

La Tasa Efectiva Mensual se traslada del metodo `CalcularTem` del escritorio:

```text
TEM (%) = redondear(((1 + TEA / 100)^(1 / 12) - 1) * 100, 5)
```

La TEM queda expresada como porcentaje y se redondea a cinco decimales antes de utilizarse en el cronograma.

### 5.4. Cuota regular con TEA

Para el tipo de interes TEA se utiliza la formula francesa sobre el saldo:

```text
i = TEM / 100
factor = (1 + i)^numero_cuotas
cuota_financiera = saldo * ((factor * i) / (factor - 1))
cuota_regular = techo((cuota_financiera + gastos_administrativos) * 100) / 100
```

El uso de `Math.Ceiling(valor * 100) / 100` procede de la regla documentada del C# y redondea la cuota regular hacia arriba al siguiente centimo.

### 5.5. Cuota para interes no TEA

La alternativa trasladada del escritorio calcula una amortizacion lineal mas interes simple mensual:

```text
cuota_financiera = saldo / numero_cuotas + saldo * (TEA / 100) / 12
cuota_regular = techo((cuota_financiera + gastos_administrativos) * 100) / 100
```

Durante el cronograma, el interes simple usa una base comercial inicial configurable, en lugar del saldo decreciente:

```text
interes_simple_periodo = redondear(base_inicial * (TEA / 100) / 12, 2)
```

### 5.6. Interes, amortizacion y saldo de cada cuota

Para TEA:

```text
interes_periodo = redondear(saldo_anterior * (TEM / 100), 2)
amortizacion = redondear(cuota_regular - gastos_administrativos - interes_periodo, 2)
saldo_nuevo = redondear(saldo_anterior - amortizacion, 2)
```

La implementacion impide que una cuota produzca amortizacion negativa o que amortice mas que el saldo disponible.

### 5.7. Meses de gracia

La regla trasladada de `FrmFichaRegistro.cs` considera los meses de gracia dentro del numero total de cuotas; no los agrega al plazo. Durante la gracia:

- el interes del periodo se establece en cero;
- se mantiene la estructura de fechas;
- al terminar la gracia se recalcula la cuota con el saldo restante y las cuotas restantes.

Esta interpretacion debe confirmarse con la politica financiera vigente, porque existen productos donde la gracia capitaliza intereses o amplia el plazo, comportamientos que no estan implementados actualmente.

### 5.8. Ajuste de la ultima cuota

La ultima cuota absorbe el saldo restante para cerrar el cronograma en cero:

```text
amortizacion_ultima = saldo_pendiente
cuota_ultima = redondear(amortizacion_ultima + interes_ultimo, 2)
saldo_final = 0
```

En el ajuste final no se vuelve a sumar el gasto administrativo. Esta es una regla expresamente atribuida al comportamiento del escritorio C#.

### 5.9. Edicion manual del cronograma

Cuando se modifica manualmente una cuota, se recalculan interes, amortizacion y saldo a partir del capital pendiente. Las fechas deben ser validas y no pueden retroceder. La ultima cuota vuelve a absorber el saldo restante.

La interfaz aun no diferencia completamente entre las opciones futuras `solo esta cuota` y `esta y las siguientes`; el motor recibe el cronograma editado completo y recalcula su resultado.

### 5.10. Fechas mensuales

La fecha de cada cuota conserva el dia de la primera cuota cuando el mes lo permite. Si ese dia no existe, utiliza el ultimo dia del mes. Por ejemplo, una primera cuota el 31 genera febrero al 28 o 29 y luego vuelve al 31 cuando corresponde. Esta logica reproduce la suma mensual atribuida al comportamiento del C#.

### 5.11. Totales mostrados en la operacion

La pantalla resume:

```text
total_intereses = suma(intereses de las cuotas)
total_amortizacion = suma(amortizaciones)
total_financiado = suma(importes de las cuotas)
total_operacion_contado = precio_venta
total_operacion_financiada = monto_inicial + total_financiado
```

Estos totales son derivados del cronograma generado. No deben confundirse con una conciliacion contable, recaudacion efectiva, mora o estado de cuenta; esos modulos todavia no existen.

### 5.12. Procedencia del contrato

La preparacion del contrato conserva equivalencias con las etiquetas Word usadas en el escritorio, entre ellas `PROYECTOAPP`, `APPEMPRESA`, `APPRUC`, `APP1APENOM`, `APP1DNI`, `CUHAPP`, `LOTEAPP`, `APPAREA`, `APPNUM`, `APPMONEDA`, `PRECIOREALAPP`, `PRECIOTOTALAPP` y `APPVENDEDOR`.

Tambien conserva la decision entre los modelos `COMPRAYVENTA`, `COMPRAYVENTA_RUC` y sus variantes de copia. Falta recibir y validar las plantillas oficiales para comprobar que todas las etiquetas, formatos, clausulas y condiciones legales coincidan con el sistema original.

## 6. Elementos que no provienen todavia de una integracion real

Es importante diferenciar la logica trasladada del Inmosoft de los datos provisionales:

- las 961 distribuciones son una fuente de demostracion preparada para cubrir las combinaciones visuales del arbol;
- clientes y vendedores se consultan desde JSON locales;
- la TEA de 8.5 % y los demas parametros son configuracion actual de demostracion;
- los nombres empresariales y proyectos del contrato son provisionales;
- el tipo de cambio por defecto es informativo y no se consulta a una fuente oficial;
- no existe sincronizacion con el Inmosoft de escritorio;
- no hay conciliacion con la base de datos productiva;
- no estan implementados pagos posteriores, cobranzas, mora, anulaciones, devoluciones ni contabilidad.

## 7. Trabajo pendiente

### 7.1. Definiciones de negocio

1. Aprobar la matriz oficial de estados y transiciones.
2. Confirmar desde que estados puede iniciarse una venta.
3. Definir reglas para liberar, anular o revertir separaciones y ventas.
4. Confirmar el tratamiento comercial de CRM.
5. Aprobar descuentos maximos y perfiles autorizados.
6. Confirmar reglas de gracia, gastos administrativos, interes simple y ajuste final.
7. Definir si el tipo de cambio convierte importes o solo se registra como referencia.
8. Definir reglas para cotitulares, cambio de titular y correcciones posteriores.

### 7.2. Equivalencia con Inmosoft de escritorio

1. Incorporar o proporcionar acceso de consulta al codigo C# oficial.
2. Identificar version, rama y fecha exacta de `FrmFichaRegistro.cs` usada como fuente.
3. Elaborar una matriz metodo C# -> clase/metodo Laravel.
4. Comparar casos reales de contado, TEA, interes simple, gracia y fin de mes.
5. Validar resultados centavo por centavo con operaciones historicas anonimizadas.
6. Revisar las consultas originales `Persona_ListarxId` y `ListarSeparacionxId`.
7. Validar plantillas Word, etiquetas, originales, copias y tipos de contrato.

### 7.3. Persistencia e integracion

1. Definir si Laravel consumira MariaDB directamente o un API del Inmosoft existente.
2. Crear el modelo definitivo de proyectos, zonas, bloques, niveles y distribuciones.
3. Crear entidades persistentes de clientes, vendedores, ventas, titulares y cuotas.
4. Implementar transacciones para que venta y cambio de estado se confirmen juntos.
5. Evitar colisiones cuando dos usuarios intenten vender la misma distribucion.
6. Diseñar migracion y reconciliacion de datos historicos.
7. Sustituir los repositorios JSON mediante las interfaces ya creadas.

### 7.4. API

1. Declarar las rutas versionadas de distribuciones y simulacion financiera.
2. Definir autenticacion para consumidores internos.
3. Documentar solicitudes, respuestas, validaciones y errores.
4. Establecer paginacion, filtros, limites y versionado.
5. Decidir si el arbol web consumira el API o mantendra llamadas directas a la capa de aplicacion.

### 7.5. Seguridad y auditoria

1. Definir roles: administrador, ventas, supervisor, contratos y solo lectura.
2. Autorizar por accion y proyecto, no solamente por acceso al panel.
3. Registrar usuario, fecha, valor anterior y valor nuevo en cada cambio comercial.
4. Proteger datos personales y documentos de identidad.
5. Establecer respaldo, retencion y recuperacion.
6. Revisar sesiones, politicas de contrasena y acceso al API.

### 7.6. Documentos

1. Recibir plantillas oficiales y aprobadas por el area legal.
2. Confirmar campos obligatorios para persona natural y juridica.
3. Implementar generacion PDF o DOCX definitiva.
4. Definir numeracion, almacenamiento, versionado y reimpresion.
5. Incorporar firmas, huellas o firma digital si forman parte del proceso real.

### 7.7. Operacion y despliegue

1. Completar variables de entorno de produccion.
2. Configurar dominio, HTTPS, correo, respaldos y monitoreo.
3. Compilar los recursos visuales para cada despliegue.
4. Regenerar caches de configuracion, rutas y vistas.
5. Establecer un procedimiento de despliegue y retorno a la version anterior.
6. Crear manual de usuario y capacitacion para el equipo comercial.

### 7.8. Modulos aun fuera del alcance actual

- cobranza y registro de pagos posteriores;
- moras, refinanciamientos y reprogramaciones;
- anulaciones, devoluciones y notas de credito;
- caja, bancos y conciliacion contable;
- comisiones de vendedores;
- reportes gerenciales y exportaciones oficiales;
- integracion con CRM externo;
- notificaciones por correo, SMS o WhatsApp;
- firma digital y archivo documental definitivo.

## 8. Ruta recomendada para completar el proyecto

### Fase 1: cierre funcional de la demostracion

- aprobar reglas de estados y ventas;
- activar y documentar el API previsto;
- completar la documentacion de usuario;
- revisar visualmente los principales flujos con el equipo comercial.

### Fase 2: certificacion contra C#

- obtener el codigo fuente original y las plantillas;
- construir la matriz de trazabilidad;
- comparar calculos y documentos con casos reales;
- registrar por escrito las diferencias aceptadas.

### Fase 3: integracion productiva

- implementar repositorios reales;
- migrar datos maestros e historicos;
- agregar transacciones, concurrencia, roles y auditoria;
- conectar documentos oficiales.

### Fase 4: salida a produccion

- ejecutar aceptacion de usuarios;
- capacitar al personal;
- preparar respaldo y retorno;
- desplegar inicialmente con seguimiento cercano;
- retirar gradualmente la dependencia del escritorio cuando exista conformidad formal.

## 9. Criterios para declarar la migracion terminada

La migracion no deberia considerarse concluida hasta que:

- las reglas comerciales esten aprobadas por responsables de Inmosoft;
- los calculos hayan sido comparados con la version oficial del C#;
- la informacion provenga de la fuente productiva y no de JSON de demostracion;
- cada venta sea transaccional, concurrente y auditable;
- los documentos hayan sido aprobados por el area legal;
- existan roles, permisos y proteccion de datos personales;
- el API y los procedimientos de integracion esten documentados;
- usuarios comerciales hayan dado conformidad al flujo completo;
- exista un procedimiento de despliegue, respaldo y recuperacion.

## 10. Conclusion

El proyecto ha logrado trasladar a una aplicacion web moderna una parte sustancial del Arbol de Ventas, el registro comercial y el calculo financiero de Inmosoft. El mayor avance no es solamente visual: la logica se ha separado en modulos e interfaces que permiten sustituir los JSON por una fuente real sin rehacer toda la aplicacion.

El principal trabajo pendiente ya no consiste en construir una maqueta, sino en certificar las reglas contra el Inmosoft C#, conectar datos productivos, formalizar seguridad y auditoria, y completar la salida documental. Hasta realizar esas actividades, el sistema debe tratarse como una demostracion funcional avanzada y no como reemplazo definitivo del sistema de escritorio.
