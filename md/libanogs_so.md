---
date: 2026-08-23 01:50
tags: ab, anuncio, guias, markdown, ablite, offsets
---

# Informe de Ingeniería Inversa: `libanogs.so` (Tencent AnoSDK)

**Archivo Analizado**: `libanogs.so`  
**Paquete Objetivo**: `com.proximabeta.mf.liteuamo` (Arena Breakout Lite)  
**Arquitectura**: ARM64 (AArch64 / ELF64)  
**Tamaño**: ~5.8 MB  
**Motor de Seguridad**: Tencent Anti-Cheat Expert (ACE) / AnoSDK Core

---

## 1. Resumen Ejecutivo y Arquitectura

`libanogs.so` (Anti-Online Game Security) es el componente principal a nivel de usuario (*userland*) del sistema de seguridad Tencent ACE. Se encarga de la comunicación de red con los servidores de telemetría, la gestión de firmas dinámicas en caliente, el cifrado de estructuras de memoria y la carga del controlador de bajo nivel (`libanort.so`).

---

## 2. Inicialización JNI y Registro Dinámico de Símbolos

### Punto de Entrada: `JNI_OnLoad` (`0x1E196C`)
Durante la carga de la librería en la máquina virtual Java de Android (JVM), `JNI_OnLoad` registra dinámicamente dos tablas de funciones nativas mediante `RegisterNatives`:

1. **Tabla de Interfaz de Juego (`com/tss/gamedemo/Game`)**:
   - `init`
   - `onPause`
   - `onResume`

2. **Tabla de Control de Seguridad (`com/gamesafe/ano/AnoSDK`)**:
   - Vincula 11 funciones nativas directas con el motor C++:
     - `AnoSDKInitEx` (`0x1D9894`): Inicialización del motor de seguridad.
     - `AnoSDKSetUserInfoWithLicense`: Autenticación del jugador y validación de licencia.
     - `AnoSDKGetReportData` / `AnoSDKGetReportData2` / `AnoSDKGetReportData3`: Búferes circulares de telemetría y anomalías.
     - `AnoSDKOnRecvData`: Receptor de paquetes crudos del servidor.
     - `AnoSDKOnRecvSignature` (`0x1D3484`): Receptor y aplicador de firmas de memoria dinámicas.
     - `AnoSDKIoctl` (`0x1CECD4`): Despachador de comandos de control.
     - `AnoSDKRegistInfoListener`: Registro de callbacks de notificación hacia el motor del juego.
     - `AnoSDKFree`: Liberación de recursos y cierre de sockets.

---

## 3. Protocolo de Red y Canal de Comandos UDP

La librería ejecuta un hilo en segundo plano con un receptor UDP activo para tareas de sincronización y diagnóstico:

### Inicialización y Puertos de Respaldo (`init_udp_service` @ `0x259A24`)
Intenta enlazar secuencialmente a una lista de 5 puertos UDP predefinidos (`dword_E557C`):
- `56888`, `56889`, `56890`, `36666`, `37777`

### Estructura del Paquete Binario (`udp_parse_packet` @ `0x25AE80`)
1. **Cabecera de 16 Bytes (Big-Endian)**:
   - `Bytes 0-1`: Versión y flags de control (`0x0100`).
   - `Bytes 2-3`: Número Mágico (`2001` / `0x07D1`).
   - `Bytes 4-7`: Contador de secuencia y subtipo.
   - `Bytes 8-11`: Longitud total del payload.
   - `Bytes 12-15`: Checksum / Reservado.

2. **Cifrado del Payload (`sub_25BD60`)**:
   - Algoritmo de cifrado XOR incremental continuo:
     $$\text{Cifrado}[i] = \text{Plano}[i] \oplus ((\text{Semilla} + i) \bmod 256)$$

3. **Comando Central (`WB_SyncWinIP` @ `sub_25B25C`)**:
   - Procesa la cadena: `func=WB_SyncWinIP&ip=<IP>&port=<PUERTO>`
   - Redirige la salida de telemetría y eventos hacia una dirección IP/puerto remota.

---

## 4. Detección de Emuladores y Entorno

En la rutina `sub_1CECD4` (asociada a `AnoSDKIoctl`), el motor inspecciona controladores virtuales del sistema (`vboxguest`, `goldfish`, `qemu_pipe`) y propiedades del sistema (`ro.hardware`, `ro.kernel.qemu`):
- Construye la etiqueta de reporte: `|emulator_name=<NombreDelEmulador>`
- Si detecta un entorno virtualizado, etiqueta el perfil del jugador para separar el emparejamiento (*matchmaking*).

---

## 5. Recepción de Firmas en Caliente (`AnoSDKOnRecvSignature` @ `0x1D3484`)

Permite a Tencent enviar patrones de bytes y reglas de detección en tiempo real sin requerir una actualización del juego:
- Recibe búfer de firma, longitud, ID de regla y flags de acción.
- Invoca el despachador `loc_1CBB90` con los códigos de comando `34` y `83`.
- Escanea de inmediato la memoria ejecutable (`.text`) o el heap buscando firmas de trampas conocidas.

---

## 6. Carga Dinámica del Controlador de Seguridad

Mediante `sub_243F48`, la librería carga en tiempo de ejecución:
- Módulo primario: `libanort.so`
- Módulo de respaldo: `libtprt.so`
- Resuelve mediante `dlsym`: **`unwind_xx_ioctl`** (interfaz de comunicación con el controlador de bajo nivel).
