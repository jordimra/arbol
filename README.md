# 🌲 Generador de Árboles de Decisión (ID3 - Accuracy)

Una herramienta web ligera y pedagógica construida en **PHP**, **JavaScript** y **CSS** que permite generar, visualizar y resolver árboles de decisión utilizando el algoritmo ID3 basado en la **Bondad de Ajuste (Accuracy)**.

Esta herramienta guía al usuario a través de un proceso tipo "Wizard" de 3 pasos, permitiendo la introducción manual de datos o la importación mediante JSON, y muestra paso a paso los cálculos matemáticos realizados para elegir cada nodo.

## ✨ Características

* **Interfaz tipo Mago (Wizard):** Navegación fluida entre Definición de Columnas, Introducción de Datos y Resolución.
* **Cálculo de Bondad Explicado:** Muestra tablas detalladas con la fórmula matemática de aciertos: `(Aciertos Rama A + Aciertos Rama B) / Total`.
* **Persistencia de Datos:** Capacidad de **Importar** y **Exportar** datasets completos en formato `.json` desde cualquier pantalla.
* **Reactividad:** Recálculo automático del árbol al cambiar la "Clase Objetivo" (Target) sin recargar la página (AJAX).
* **Visualización Jerárquica:** Muestra el árbol resultante de forma clara e indentada (ej: `➔ Clase es 1`).
* **Sin Base de Datos:** Funciona totalmente en memoria y con archivos locales, no requiere MySQL ni configuraciones complejas.

## 🚀 Instalación y Uso

### Prerrequisitos
Necesitas un servidor local que pueda ejecutar **PHP** (como XAMPP, MAMP, Laragon o Docker).

### Pasos
1.  Clona este repositorio en tu carpeta de servidor web (ej. `htdocs` o `www`):
    ```bash
    git clone https://github.com/jordimra/arbol
    ```

2.  Asegúrate de tener los 3 archivos principales en la misma carpeta:
    * `index.php` (Lógica Backend y Vista)
    * `script.js` (Lógica Frontend y AJAX)
    * `style.css` (Estilos)

3.  Abre tu navegador y ve a: `http://localhost/arbol/`

## 🧠 ¿Cómo funciona el Algoritmo?

A diferencia del ID3 estándar que usa Entropía de Shannon, esta herramienta selecciona el mejor atributo basándose en la **Tasa de Aciertos (Accuracy)** o Error de Clasificación.

Para cada atributo candidato:
1.  Divide el conjunto de datos según los valores del atributo.
2.  En cada subconjunto, determina la clase mayoritaria (la "apuesta" ganadora).
3.  Suma los aciertos de todos los subconjuntos.
4.  Calcula la bondad:

```math
Bondad = (Aciertos_Rama_1 + Aciertos_Rama_2 + ...) / Total_Instancias
```

El atributo con mayor bondad (más cercano a 1) es seleccionado como nodo.

## 📂 Estructura del Proyecto

```text
/
├── index.php      # Contiene el HTML y la lógica PHP del algoritmo ID3
├── script.js      # Maneja la navegación, validaciones y peticiones AJAX
├── style.css      # Estilos modernos, responsive y animaciones
└── README.md      # Documentación
```

## 🛠️ Tecnologías

* **PHP:** Procesamiento del algoritmo y generación de tablas de cálculo.
* **JavaScript (Vanilla):** Manejo del DOM, navegación SPA (Single Page Application feel) y Fetch API.
* **CSS3:** Flexbox, animaciones y diseño limpio.
* **JSON:** Formato de intercambio de datos.

## 📝 Ejemplo de Dataset (JSON)

Puedes usar este formato para importar datos rápidamente:

```json
{
  "cols": "X1, X2, Clase",
  "data": [
    "1, 1, 1",
    "0, 1, 0",
    "1, 0, 1",
    "0, 0, 0"
  ],
  "target": "Clase"
}
```

## 📄 Licencia

Este proyecto es de código abierto. Siéntete libre de usarlo para propósitos educativos o personales.
