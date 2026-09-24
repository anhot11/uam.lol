---
date: 2026-08-23 01:53
tags: ab, ablite, anuncio, guias, markdown, offsets
---

# Informe de Ingeniería Inversa: `libanort.so` (Tencent ACE Driver)

**Archivo Analizado**: `libanort.so`  
**Ecosistema**: Tencent Anti-Cheat Expert (ACE) / TP Runtime  
**Paquete Objetivo**: `com.proximabeta.mf.liteuamo` (Arena Breakout Lite)  
**Arquitectura**: ARM64 (AArch64 / ELF64)  
**Tamaño del Binario**: ~1.7 MB (2,395 Funciones Analizadas)

---

## 1. Resumen Ejecutivo y Rol en el Sistema

`libanort.so` es el controlador en tiempo de ejecución (*runtime security driver*) de bajo nivel de Tencent ACE. Es cargado dinámicamente mediante `dlopen` por `libanogs.so` para establecer un canal seguro con las llamadas al sistema (*syscalls*) y los módulos del kernel de Linux/Android, eludiendo la capa estándar de `libc.so`.

---

## 2. Puntos de Entrada y Símbolos Exportados

El binario exporta 6 puntos clave de interacción:

| Símbolo | Dirección Virtual | Categoría | Propósito Técnico |
| :--- | :--- | :--- | :--- |
| **`unwind_xx_ioctl`** | `0x0BA8F4` | Interfaz IOCTL | Despachador de comandos de control con el kernel y espacio de usuario. |
| **`unwind_xx_info_query`** | `0x0BA56C` | Consulta de Estado | Diccionario seguro multihilo para consultar el estado del driver y la integridad. |
| **`tp_syscall_imp`** | `0x146940` | Syscalls Directas | Envoltorio de `linux_eabi_syscall` que evade ganchos en `libc.so`. |
| **`JNI_OnLoad`** | `0x02630C` | Inicialización JNI | Registro de ganchos durante el arranque en la JVM. |
| **`g_aco_array`** | `0x1A4948` | Tabla de Punteros | Despachador de funciones internas ofuscadas. |
| **`g_acf_array`** | `0x1A3010` | VTable de I/O | Tabla de funciones personalizadas de archivo y lectura de `/proc/self/maps`. |

---

## 3. Generador Dinámico de Shellcode y Syscalls (`sub_120D80`)

Para que herramientas de análisis estático o ganchos en memoria no puedan interceptar las llamadas al kernel, `libanort.so` no almacena las instrucciones `SVC 0` en el binario estático. En su lugar, las genera dinámicamente en tiempo de ejecución:

### Flujo de Ejecución de `sub_120D80`:
1. **Asignación de Memoria Anónima**: Llama a `mmap` con permisos de lectura y escritura (`PROT_READ | PROT_WRITE`).
2. **Descifrado de Instrucciones ARM64**: Toma los 56 bytes cifrados en `byte_170631` y les aplica una operación XOR con la clave `0x1D`.
3. **Verificación Canario de Integridad**: Calcula el hash CRC32 de los bytes descifrados mediante `sub_11CD84`. Si el resultado difiere de `-993659912` (`0xC4C5F3F8`), ejecuta de inmediato **`kill(getpid(), SIGKILL)`**.
4. **Activación de Ejecución**: Marca la página como ejecutable (`PROT_READ | PROT_EXEC`) con `mprotect` y almacena el puntero en `qword_1A4FA0`.

### Ensamblador ARM64 Descifrado:
```armasm
MOV  X8, X0          ; Carga el número de llamada al sistema en X8
MOV  X0, X1          ; Pasa los argumentos a los registros X0-X5
MOV  X1, X2
MOV  X2, X3
MOV  X3, X4
MOV  X4, X5
MOV  X5, X6
SVC  0               ; Llamada directa al kernel sin pasar por libc
CMN  X0, #4096       ; Comprobación de código de error (errno)
CNEG X0, X0, HI
RET                  ; Retorno al código llamante
```

---

## 4. Tabla de Interceptores de I/O Privada (`g_acf_array` @ `0x1A3010`)

Tencent sustituye las funciones habituales de C (`fopen`, `fread`, `fwrite`, `fclose`) por wrappers internos para evitar ganchos en la GOT:

```
                     g_acf_array [0x1A3010]
                               │
   ┌───────────┬───────────────┼───────────────┬───────────┐
   ▼           ▼               ▼               ▼           ▼
[fopen]     [fread]         [fwrite]        [fclose]    [read_chk]
0x0BC7C0    0x0BCB6C        0x0BCE98        0x0BD1D4    0x0BB7C8
   │           │
   ▼           ▼
[scanner]   [maps_parser]
0x0BAFD8    0x0323F4
```

- **`sub_0323F4` (`0x0323F4`)**: Lector encubierto de `/proc/self/maps`. Examina las librerías cargadas, detecta inyecciones de herramientas de trampas (`frida`, `substrate`, `xposed`) y busca páginas con permisos simultáneos de escritura y ejecución (`rwx`).
- **`sub_BC7C0` (`0x0BC7C0`)**: Apertura de archivos protegida por ofuscación de flujo de control (CFF).
- **`sub_BCB6C` (`0x0BCB6C`)**: Lectura de archivos con comprobación de integridad en caliente.
- **`sub_BCE98` (`0x0BCE98`)**: Volcado de trazas de pánico y detección en archivos temporales (`tmp.xx.dat`).

---

## 5. Motor Central de Hashes e Integridad CRC32 (`sub_11CD84`)

El driver valida continuamente la memoria de `libUE4.so`, `libanogs.so` y sus propias cabeceras mediante un algoritmo **IEEE 802.3 CRC32**:

```c
// Descompilación de sub_11CD84:
__int64 __fastcall sub_11CD84(char *a1, unsigned int a2)
{
  __int64 v2; // x8
  unsigned int v3; // w9
  char v4; // t1

  if ( a2 == 0 )
    return 0;
  v2 = a2;
  v3 = -1;
  do
  {
    v4 = *a1++;
    --v2;
    v3 = dword_16C980[(unsigned __int8)(v4 ^ v3)] ^ (v3 >> 8);
  }
  while ( v2 != 0 );
  return ~v3;
}
```

- **Tabla de Polinomios**: `dword_16C980` (Tabla precalculada de 256 elementos basada en `0xEDB88320`).
- **Puntos de Control**: **51 puntos de llamada** en todo el binario que verifican la tabla GOT, las cabeceras ELF y las funciones críticas de `libUE4.so`.

---

## 6. Base de Datos de Telemetría Singleton (`unwind_xx_info_query` @ `0x0BA56C`)

- Se inicializa de forma segura mediante `pthread_once(&dword_1A5090)` asignando la instancia en `qword_1A5088`.
- Las consultas se sincronizan mediante mutex (`sub_1319CC` y `sub_11C874`) para devolver parámetros como `driver_version`, `integrity_status` y flags de depuración.

---

## 7. Manejadores de Señales y Trampas Anti-Depuración (`sigaction`)

El driver intercepta señales críticas del procesador:
- **`SIGTRAP` (Señal 5)**: Detecta puntos de interrupción colocados por depuradores (GDB, LLDB, IDA Pro).
- **`SIGSEGV` (Señal 11)**: Detecta accesos a páginas de memoria marcadas como trampa (`PROT_NONE`).
- **Comportamiento**: Si la trampa ocurre fuera de las rutinas autorizadas, finaliza el proceso de inmediato con `kill(getpid(), SIGKILL)`.
