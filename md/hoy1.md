---
title: Investigación de sesión — Arena Breakout Lite ESP
date: 2026-08-23 17:49
updated: 2026-08-23 17:52
---

# Investigación de sesión — Arena Breakout Lite ESP
**Fecha:** 2026-08-23
**Binario:** `libUE4.so` (254 MB, AB Lite `com.proximabeta.mf.liteuamo`)
**IDA Pro:** `libUE4.so.i64` abierto en puerto 16666
**Kernel:** no soportado · Modo stealth 

---

## 1. Globals de runtime confirmados en el device

| Global | Dirección runtime | Relativo a libbase | Notas |
|--------|-------------------|-------------------|-------|
| `libbase` | varía (ASLR) | — | Base de `libUE4.so` |
| `GName / FNamePool` | varía | `rel=0xEDE48C0` | Consistente cada sesión |
| `GUObjectArray` | varía | `rel=0xEE047F0` | Consistente cada sesión |
| `GWorld` (slot .bss) | varía | `rel=0xD1AF118` | Slot que apunta al UWorld heap — hay que desreferenciar |

> IMPORTANTE: `*GWorldSlot` = UWorld heap ptr real. El slot mismo es lo que encontramos en .bss.

---

## 2. Offsets CONFIRMADOS por IDA Pro (libUE4.so)

| Campo | Offset | Cómo se confirmó |
|-------|--------|-----------------|
| `APlayerController::PlayerCameraManager` | +0x1DB0 | Disasm 0x6442BFC: MOV W9,#0x1DB0; LDR X8,[X8,#0x1DB0] |
| `APlayerCameraManager::CameraCachePrivate` | +0x9E0 | Ctor sub_648ADD0: FCameraCacheEntry[1] init en v29+2528=0x9E0 |
| `FCameraCacheEntry::POV` dentro del entry | +0x10 | Timestamp(4)+pad(12) antes de FMinimalViewInfo |
| CameraCachePrivate.POV (offset final) | 0x9F0 | 0x9E0 + 0x10 |
| `USkeletalMeshComponent::CachedBoneSpaceTransforms` | +0x9A8 | FProperty descriptor 0xE5C5768 campo +0x54 = 0x9A8 |
| `FMinimalViewInfo::Location` | +0x00 | Spec |
| `FMinimalViewInfo::Rotation` | +0x0C | Spec |
| `FMinimalViewInfo::FOV` | +0x18 | Spec |

## Offsets NO confirmados (pendientes)

| Campo | Estado |
|-------|--------|
| `ACharacter::Mesh` | String "Mesh" sin xrefs utiles. Asumido 0x468 con fallback scan |
| `USkeletalMeshComponent::ComponentToWorld` | Deteccion por quaternion valido en 0x1C0-0x240 |
| `UWorld::PersistentLevel` | Asumido +0x30 pero nunca validado — puede estar desplazado |
| `ULevel::Actors TArray` | Asumido +0x98 pero sin confirmar |

---

## 3. Cadena de camara (offsets confirmados IDA)

```
UWorld* (heap)
  +0x180 → OwningGameInstance* (scan 0x170-0x1A0)
    +0x38 → LocalPlayers.data*
      [0] → ULocalPlayer*
        +0x30 → APlayerController*
          +0x1DB0 → APlayerCameraManager*  [IDA CONFIRMADO]
            +0x9F0 → FMinimalViewInfo (CameraCachePrivate.POV)  [IDA CONFIRMADO]
              +0x00 → Location XYZ
              +0x0C → Rotation Pitch/Yaw/Roll
              +0x18 → FOV
```

Fallbacks para CamPOV: 0x9F0, 0x9E0, 0x1AF0, 0x1AE0
Fallbacks para PCM: 0x1DB0, 0x2B8, 0x2C0, 0x340

---

## 4. Problema persistente: Actors = 0

### Sintoma
Actors=0, Pawns=0, Meshes=0, Camera POV=NO tanto en lobby como en partida.

### Causa probable
UWorld::PersistentLevel en AB Lite NO esta en +0x30.
AB Lite agrega campos anti-cheat en sus clases base (comprobado: PlayerCameraManager
esta en +0x1DB0 en lugar del estandar +0x2B8 — 6x mas grande que lo normal).
Lo mismo aplica a UWorld: PersistentLevel puede estar en +0x60, +0x80, +0xA0, etc.

### Solucion implementada — Nuclear Scan

```
Para loff = 0x20 hasta 0x200 (paso 8):
  lcandidate = read(uworldPtr + loff)
  si no es heap ptr valido: siguiente

  Para aoff = 0x60 hasta 0x200 (paso 8):
    arr = read(lcandidate + aoff)
    cnt = read(lcandidate + aoff + 8)
    si arr no es heap o cnt fuera de (1, 2000): siguiente

    actor0 = read(arr)
    vtable = read(actor0)
    si vtable dentro de libUE4.so: ENCONTRADO
```

Ventaja: funciona independientemente del offset real de PersistentLevel.

---

## 5. ESPInitThread — fix critico

Problema original: condicion (Uworld==0 || GName==0 || MatrixBase==0)
→ MatrixBase NUNCA se encuentra en AB Lite
→ scan_globals() corria cada 1 segundo indefinidamente
→ logs mostraban el scan en bucle

Solucion:
- Condicion cambiada a: (GName==0 || g_GWorldSlot==0)
- g_GWorldSlot guarda la direccion del slot .bss (permanente por sesion)
- Uworld = *g_GWorldSlot se refresca cada ciclo (10s una vez estable)
- MatrixBase es opcional — el ESP usa POV directo de PlayerCameraManager

---

## 6. GWorld Scanner (PatternScanner.h)

Busqueda heuristica en regiones rw-p de libUE4.so:
```
Para cada qword como candidate:
  Si candidate es heap ptr (0x7000000000+):
    level = read(candidate + 0x30)
    Si level es heap ptr:
      actorArray = read(level + 0x98)
      actorCount = read(level + 0xA0)
      owningWorld = read(level + 0xA8) || read(level + 0xB0)
      Si owningWorld==candidate OR (actorArray valido y 0<=actorCount<3000):
        → retorna direccion del slot
```

Resultado: rel=0xD1AF118 encontrado consistentemente en todas las sesiones.

---

## 7. Funciones de libUE4.so identificadas

| Funcion IDA | Descripcion |
|------------|-------------|
| sub_648ADD0 | Constructor de APlayerCameraManager |
| sub_6277C94 | Constructor de USkeletalMeshComponent (confirma +0x9A8) |
| 0x6442BFC (region) | Init de APlayerController (confirma +0x1DB0) |

---

## 8. Indices de huesos (Bone_And_Camera_Specification.md)

| Hueso | Indice |
|-------|--------|
| Root | 0 |
| pelvis | 1 |
| spine_03 | 4 |
| neck_01 | 5 |
| head | 6 |
| upperarm_l | 8 |
| upperarm_r | 32 |
| lowerarm_l | 10 |
| lowerarm_r | 34 |
| hand_l | 11 |
| hand_r | 35 |
| foot_l | 58 |
| foot_r | 62 |

FTransform: stride=0x30 (48 bytes)
  +0x00 Quaternion XYZW
  +0x10 Translation XYZ
  +0x20 Scale3D XYZ

---

## 9. Constantes de codigo

```cpp
// CONFIRMADOS IDA:
#define ABLITE_PC_CAMERA_MGR    0x1DB0u   // APlayerController::PlayerCameraManager
#define ABLITE_CAM_CACHE_POV    0x9F0u    // APlayerCameraManager CameraCachePrivate.POV
#define ABLITE_BONE_ARRAY_OFF   0x9A8u    // USkeletalMeshComponent::CachedBoneSpaceTransforms

// Pendientes:
// ACharacter::Mesh:         0x468 (asumido, fallback scan 0x468-0x4A0, 0x2A8-0x320)
// ComponentToWorld:         deteccion quaternion en 0x1C0-0x240
```

---

## 10. Anti-cheat conocido (no tocar)

| Sistema | String en .rodata | Descripcion |
|---------|-------------------|----|
| AntiCheatAIData | 0x0E1044F | Mide aceleracion angular del aim |
| SGGunSoundRecordArray | 0x0E10C78 | Compara disparos con dano servidor |
| ScreenShot | 0x0F9A867 | Screenshot silenciosa si hay sospecha |
| SpeedHack | 0x11F0408 | Valida velocidad contra fisica servidor |

---

## 11. Pendientes para proxima sesion

1. Confirmar ACharacter::Mesh offset en IDA
   - Buscar el ctor de ASGCharacterBase que llame sub_6277C94
   - Ver STR X0, [X_this, #MESH_OFFSET] despues del BL

2. Confirmar UWorld::PersistentLevel offset en IDA
   - Buscar funciones que accedan a GWorld y luego al level
   - Alternativa: el nuclear scan lo encontrara en runtime y loguear el levelOff

3. Verificar nuclear scan en lobby (debe dar Actors > 0 con el personaje visible)

4. Si nuclear scan funciona: guardar levelOff y actorOff, hardcodearlos

5. Confirmar ComponentToWorld offset buscando identity quaternion en ctor USceneComponent

---

*Fin de sesion 2026-08-23. Proxima sesion: continuar desde punto 11.*

