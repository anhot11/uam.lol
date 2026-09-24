---
date: 2026-08-23 01:52
tags: ab, ablite, anuncio, guias, markdown, offsets
---

# Informe de Ingeniería Inversa: `libUE4.so`

**Archivo Analizado**: `libUE4.so`  
**Juego**: Arena Breakout Lite (`com.proximabeta.mf.liteuamo`)  
**Desarrollador / Distribuidor**: MoreFun Studios / Tencent Games / Level Infinite  
**Motor**: Unreal Engine 4 (Compilación móvil personalizada)  
**Tamaño del Binario**: 254.7 MB  
**Arquitectura**: ARM64 (AArch64 / ELF64)

---

## 1. Distribución de Memoria y Segmentos

```
+-------------------+-----------------+-----------------+---------------+------------------------------------+
| Nombre Segmento   | Dirección Inicio| Dirección Fin   | Tamaño        | Propósito Arquitectónico           |
+-------------------+-----------------+-----------------+---------------+------------------------------------+
| .rodata           | 0x06D2800       | 0x14C5654       | 14.6 MB       | RTTI, Tablas de Strings y Clases   |
| .text             | 0x3491500       | 0xD185098       | 164.8 MB      | Código Máquina Ejecutable          |
| .data.rel.ro      | 0xD18D600       | 0xE721838       | 22.1 MB       | Punteros Reubicables de Solo Lect. |
| .got / .got.plt   | 0xE7251E0       | 0xE732F68       | 55.4 KB       | Tablas de Desplazamiento Global    |
| .data             | 0xE736F70       | 0xE862360       | 1.2 MB        | Variables Globales en Tiempo Ejec. |
+-------------------+-----------------+-----------------+---------------+------------------------------------+
```

---

## 2. Estructura del Mundo y Sub-sistemas (`GWorld`)

El mundo del juego se divide en 4 sub-sistemas modulares:
- **`GWorldAvatarSubsystem`** (`0x0E89504`): Gestiona modelos 3D de personajes, skins y accesorios.
- **`GWorldWeaponSubsystem`** (`0x0EB3216`): Administra armas activas, balística, proyectiles e impactos.
- **`GWorldInventorySubsystem`** (`0x10295C3`): Controla el inventario táctico, mochilas, chalecos y loot.
- **`GWorldClientPerformanceSubsystem`** (`0x1000B88`): Optimización de rendimiento dinámico y LOD.

---

## 3. Anatomía del Jugador y Salud Segmentada

El juego no utiliza una barra de vida única, sino daño táctico distribuido por miembros:

- **Hitboxes de Salud (`BodyPart` @ `0x0DF91AA`)**:
  - `HeadHealth` (`0x11ED78B`): Cabeza/cerebro (muerte instantánea al llegar a 0).
  - `ChestHealth` (`0x12E9A2A`): Tórax y órganos vitales (desangrado mortal al vaciarse).
  - `StomachHealth` (`0x0E6A1F1`): Abdomen (drenaje extremo de comida y agua al destruirse).
  - `RightArmHealth` / `LeftArmHealth` (`0x105BBC9`): Brazos (causa temblores al apuntar y recarga lenta).
  - `LeftLegHealth` / `RightLegHealth` (`0x1299D0C`): Piernas (impide esprintar y causa daño al saltar).

- **Metabolismo y Estados**:
  - `Hydration` (`0x1270287`): Nivel de hidratación/sed.
  - `Energy` (`0x0E0E745`): Hambre y regeneración de estamina.
  - `Stamina` (`0x10AB4A0`): Barra de fatiga física.
  - `Fracture` (`0x0E0E1EE`) / `Pain` (`0x0DFAE64`): Estados de fractura ósea y dolor visual.

- **Blindaje y Protección**:
  - `Helmet` (`0x0E3A242`) / `Vest` (`0x0E0DE0F`): Casco y chaleco antibalas.
  - `ArmorLevel` (`0x10D32F7`): Nivel de protección (Clase 1 a 6).
  - `Durability` (`0x0E2DD72`): Puntos de vida del blindaje.

- **Movimiento y Red**:
  - `MaxWalkSpeed` (`0x0E6CE9A`): Velocidad base de desplazamiento.
  - `JumpZVelocityScale` (`0x0E0E6B9`): Multiplicador de impulso de salto.
  - `TeamId` (`0x0E0DA1C`): Identificador de escuadrón.
  - `IsAI` (`0x0E12C2F`): Distingue bots/scavs de jugadores reales.

---

## 4. Balística y Sistema de Armas (`ASGWeapon` / `SGWeaponRecoilComponent`)

- **Categorías (`EWeaponTypeBaseZero` @ `0x0E0E604`)**:
  - `Pistol` (`0x0E0E22C`), `Rifle` (`0x0E3B9F4`), `SniperRifle` (`0x0E3CF11`), `SMG` (`0x1030B67`), `Shotgun` (`0x0E5FAB5`), `Melee` (`0x0E0FAF9`), `Grenade/Throw` (`0x0E0DEDD`).

- **Propiedades de Disparo y Balística**:
  - `FireRatePerMinute` (`0x0E3ED0D`): Cadencia de tiro (disparos por minuto).
  - `MuzzleVelocity` (`0x10D2BF2`): Velocidad de salida del proyectil.
  - `BulletSpeed` (`0x0F1C89D`): Velocidad de viaje y caída por gravedad.
  - `ReloadTime` (`0x0FDDCB0`): Tiempo de recarga.

- **Control de Retroceso (`SGWeaponRecoilComponent` @ `0x1079779`)**:
  - `RecoilHorizontal` (`0x0F89AA4`): Fuerza base de retroceso horizontal.
  - `RecoilHorizontalTemp` (`0x0E12A6C`): Acumulador dinámico de desviación horizontal.
  - `RecoilVerticalTemp` (`0x0E8F733`): Acumulador dinámico de elevación vertical.
  - `RecoilRecoverAlgorithm` (`0x0F61A5D`): Algoritmo de recuperación (0 = Desactivado/None).
  - `RecoilRecoverTime` (`0x0F19FB2`): Tiempo de retorno del visor al punto cero.
  - `SpreadDecreaseSpeed` (`0x121B3D9`): Velocidad de cierre del cono de dispersión.

---

## 5. Cámara, Esqueleto y Proyección Espacial (World-To-Screen)

- **Cámara (`APlayerCameraManager` / `CameraCachePrivate` @ `0x0E1B750`)**:
  - Contiene la estructura `FMinimalViewInfo` con posición $X, Y, Z$, rotación ($\text{Pitch}, \text{Yaw}, \text{Roll}$) y `FOV` (Campo de Visión).
- **Huesos (`USkeletalMeshComponent` @ `0x0DF8303`)**:
  - Almacena el array `CachedBoneSpaceTransforms` (`0x1101A0A`), donde cada hueso ocupa `0x30` bytes (48 bytes) como un `FTransform` (Cuaternión de Rotación + Vector de Posición).
  - Huesos principales: `head` (`0x0E1CE92`), `neck_01`, `spine_03` (`0x0E02F15`), `pelvis` (`0x0EA925F`), extremidades y `Root` (`0x0E427B5`).

---

## 6. Cifrado de Matrices (`DecryptEngine->Transform = VM::TransformEncrypt`)

Tencent ACE aplica un cifrado virtualizado a las matrices de transformación en la RAM para que las coordenadas no sean legibles en flotantes planos.
- **Rutina de Desencriptado (`TransformToMatrix` @ `0x11D0318`)**:
  - Convierte el cuaternión $(Q_x, Q_y, Q_z, Q_w)$ en una matriz de rotación 4x4.
  - Multiplica la matriz del hueso por la matriz `ComponentToWorld` para obtener la coordenada global real en el mapa.

---

## 7. Máquinas Virtuales Embebidas (VMs)

`libUE4.so` integra 3 motores de ejecución concurrentes:
1. **Lua VM (UnLua)**: `UnLuaManager` (`0x11311EE`), `LuaState` (`0x11FAFAD`), `LuaFunctionInjection` (`0x0E221CA`). Utilizado para interfaz, inventario y eventos en tiempo real.
2. **JavaScript VM (Puerts con V8)**: `JsEnv` (`0x0F1B790`), `PuertsAppIndexPath` (`0x0E4D089`), `V8 Core` (`0x06D5BFF`). Módulos dinámicos y tienda.
3. **Blueprint VM (Kismet)**: `Kismet` (`0x0EBFFF5`), `UBlueprintGeneratedClass` (`0x0E19740`). Bytecode nativo de Unreal Engine.

---

## 8. Sistemas Ocultos de Detección y Trampas de Telemetría

1. **Trampa de Valor de Loot (`ItemRealValueMap_Key` @ `0x1121097` / `SafeGuard`)**:
   - Guarda precios ficticios en la memoria y el valor real encriptado para detectar trayectorias directas hacia objetos valiosos (Anti-Loot ESP).
2. **Grabadora Acústica de Disparos (`SGGunSoundRecordArray` @ `0x0E10C78` / `ServerWhistle`)**:
   - Compara las fuentes de sonido con los registros de daño del servidor para detectar disparos imposibles (*Silent Aimbot* / *Magic Bullet*).
3. **Rastreador de Puntería por IA (`AntiCheatAIData` @ `0x0E1044F` / `OnEscapeReport`)**:
   - Analiza la aceleración angular y suavidad de movimiento contra patrones robóticos.
4. **Captura Silenciosa de Pantalla (`ScreenShot` @ `0x0F9A867` / `OnScreenShot`)**:
   - Captura el búfer de imagen en segundo plano y lo sube al servidor si se superan ciertos límites de sospecha.
5. **Detector de Anomalías de Movimiento (`SpeedHack` @ `0x11F0408`)**:
   - Valida la distancia recorrida en relación a `MaxWalkSpeed` y `TimeDilation` (`0xE43346`).
