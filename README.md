# PJ5 Gaming Center (ampliación)

**Proyecto:** Ampliación de la aplicación web para la gestión de un Gaming Center.  
**Grupo:** PokeDaw  
**Curso:** DAW2  
**Módulo:** 0616 proyecto intermodular

---

## 1. Descripción del proyecto

Este proyecto amplía la aplicación web del Gaming Center desarrollada en el PJ1.

Además de ocupar y liberar módulos, ahora la aplicación tiene **roles de personal**: el administrador gestiona el personal y los recursos (salas con su imagen, módulos y sitios de juego), los gamemasters reservan módulos por franjas y adaptan los módulos con los sitios del inventario, el gerente consulta el estado y el histórico, y el personal de mantenimiento saca de producción los sitios averiados y los vuelve a poner cuando se reparan.

## 2. Tecnologías utilizadas

- **Frontend:** HTML5, CSS3 y JavaScript (validaciones en el cliente).
- **Alertas y confirmaciones:** SweetAlert2 (desde CDN).
- **Backend:** PHP 8 con sesiones.
- **Base de datos:** MySQL.
- **Acceso a datos:** PDO con consultas preparadas.
- **Control de versiones:** Git y GitHub.

## 3. Funcionalidades de la aplicación

### Todos los roles
- Inicio y cierre de sesión. Cada rol entra en su página y solo ve las opciones de su menú.
- Las contraseñas se guardan cifradas con `password_hash`.

### Administrador
- **CRUD de personal** con rol (administrador, gamemaster, gerente o mantenimiento). Los usuarios se eliminan, no se desactivan.
  - Si un gamemaster tiene ocupaciones o reservas pendientes, al eliminarlo se reasignan a otro gamemaster.
  - Las ocupaciones terminadas guardan el nombre de quien las gestionó, así el histórico no se pierde.
- **CRUD de salas** con imagen. La imagen se sube y se cambia desde el formulario y se guarda con un nombre único generado en el servidor.
- **CRUD de módulos.** La capacidad de cada módulo se calcula contando sus sitios de juego operativos.
- **CRUD de sitios de juego** (inventario), con su asignación a un módulo.
- Todas las modificaciones (UPDATE) y eliminaciones se confirman con SweetAlert.
- Todos los listados tienen **filtros sumativos**: se pueden combinar varios a la vez.

### Gamemaster
- Panel con el estado de cada módulo: **Libre**, **Ocupado** o **Reservado** (hoy), con la imagen de cada sala.
- **Ocupar** un módulo eligiendo la hora de fin, sin pisar la próxima reserva.
- **Reservar** un módulo para un día y una franja. Se comprueba que no sea una fecha pasada, que los jugadores quepan y que la franja no se solape con otra. Cuando llega la hora, la reserva aparece como ocupación.
- **Cancelar** sus reservas y **liberar** sus ocupaciones en curso.
- **Inventario:** añadir sitios libres del inventario a los módulos y quitarlos. Los sitios nunca aparecen de la nada, y no se puede quitar un sitio si el módulo se queda sin capacidad para una ocupación o reserva.

### Gerente
- Consulta del estado de las salas y del histórico.

### Mantenimiento
- Marcar sitios de juego como **averiados**: salen de producción, se retiran de su módulo y no se pueden asignar a ninguno hasta que se reparen.
- Marcar sitios como **reparados**: vuelven al inventario sin asignar y un gamemaster los puede añadir a cualquier módulo.

### Histórico
- Ocupaciones y reservas con su estado, filtrables por sala, módulo, gamemaster, estado y rango de fechas, con **paginación**.

## 4. Requisitos e instalación

### 4.1 Requisitos previos

- PHP 8.
- MySQL 8 o superior.
- Apache o servidor web equivalente (por ejemplo, WAMP).
- Navegador web actualizado con conexión a internet (para SweetAlert2).

### 4.2 Instalación

1. Clonar el repositorio:

   ```bash
   git clone https://github.com/ivan-grandee/Grup1_DAW2_PJ5_A01_GamingCenter_2.git
   ```

2. Copiar el proyecto en el directorio del servidor web.

3. Importar el archivo `sql/db_pj2_ampliem_gamingCenter.sql`. El script borra y vuelve a crear la base de datos `gaming_center_app` con los datos de prueba.

4. Revisar los datos de conexión a MySQL en `config/conexion.php`.

5. Iniciar Apache y MySQL.

6. Acceder desde el navegador:

   `http://localhost/Grup1_DAW2_PJ5_A01_GamingCenter_2/`

Las imágenes que se suben desde la aplicación se guardan en `uploads/salas/`. La carpeta se crea sola la primera vez.

## 5. Base de datos

La base de datos se llama **gaming_center_app**.

### Tablas

| Tabla | Descripción |
|---|---|
| personal | Usuarios del personal con su rol. |
| salas | Salas del Gaming Center con su tipo y su imagen. |
| modulos | Módulos de juego de cada sala. |
| sitios_juego | Inventario de sitios de juego (PC, mandos, simuladores...) con su estado. |
| modulos_sitios | Qué sitios tiene asignados cada módulo. Un sitio solo puede estar en un módulo. |
| ocupaciones | Ocupaciones y reservas. El estado se calcula con las fechas de inicio y fin. |

### Datos de prueba

- 6 usuarios del personal (uno o más de cada rol).
- 9 salas, cada una con su imagen en `assets/salas/`.
- 37 módulos.
- 97 sitios de juego, algunos sin asignar y uno fuera de servicio.
- 10 ocupaciones: finalizadas, en curso y reservadas. Las fechas son relativas al día en que se importa el SQL, así siempre hay ejemplos de cada estado.

## 6. Usuarios de prueba

| Usuario | Contraseña | Rol |
|---|---|---|
| ivan | qweQWE123 | Administrador |
| esteban | qweQWE123 | Gamemaster |
| carlos | qweQWE123 | Gamemaster |
| laura | qweQWE123 | Gamemaster |
| javi | qweQWE123 | Gerente |
| nil | qweQWE123 | Mantenimiento |

*Estas credenciales son únicamente para realizar pruebas del proyecto.*

## 7. Guía de uso

### 7.1 Inicio de sesión
Se entra con uno de los usuarios de prueba. Cada rol va directamente a su página: el administrador a Personal, el gamemaster y el gerente al estado de las salas, y mantenimiento a su página.

### 7.2 Administración
Desde el menú del administrador se gestionan el personal, las salas, los módulos y los sitios de juego. Cada página tiene un formulario para añadir o modificar y un listado con filtros. Al modificar o eliminar se pide confirmación.

### 7.3 Estado de las salas, ocupar y liberar
El gamemaster ve cada sala con su imagen y el estado de sus módulos. Para ocupar un módulo indica el número de jugadores y la hora de fin. Para liberarlo pulsa "Liberar módulo"; solo puede liberar sus propias ocupaciones.

### 7.4 Reservas
En "Reservas" el gamemaster elige el módulo, el día, la franja y los jugadores. En la tabla de debajo puede cancelar sus reservas.

### 7.5 Inventario
En "Inventario" el gamemaster filtra los sitios sin asignar, los añade a un módulo o los devuelve al inventario.

### 7.6 Mantenimiento
El personal de mantenimiento marca un sitio como averiado cuando no funciona (se retira de su módulo) y como reparado cuando vuelve a funcionar (vuelve al inventario libre).

### 7.7 Histórico
Todas las ocupaciones y reservas, con filtros que se pueden combinar y paginación.

## 8. Integrantes, roles y responsabilidades

| Integrante | Rol | Tareas desarrolladas |
|---|---|---|
| Ivan | Coordinador | [Detallar tareas realizadas] |
| Carlos | Impulsor | [Detallar tareas realizadas] |
| Javi | Diseño y Front | [Detallar tareas realizadas] |
| Nil | Histórico y JS cliente | [Detallar tareas realizadas] |
| Esteban | Finalizador | [Detallar tareas realizadas] |

## 9. Organización del trabajo y GitHub

- **Repositorio:** https://github.com/ivan-grandee/Grup1_DAW2_PJ5_A01_GamingCenter_2.git
- **Planificación:** Diagrama de Gantt.
- **Seguimiento:** Reuniones diarias (*Daily Meetings*).

## 10. Documentación adicional

- **Diagrama Gantt:** `Gantt/Gantt_Gaming_Center.xlsx`.
- **Mockup:** `DiseñoFigma.fig`.
- **Distribución de salas:** `salas.md` y `distribución gaming center.webp`.
- **Base de datos:** `sql/db_pj2_ampliem_gamingCenter.sql`.

---

**Proyecto realizado por el equipo de PokeDaw – DAW2.**
