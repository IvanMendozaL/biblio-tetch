<?php
// Configura la codificación a UTF-8 para manejar acentos
header('Content-Type: text/html; charset=utf-8');

/**
 * =========================================================================
 * PROYECTO BIBLIOTECH: GESTIÓN DE LIBROS
 * =========================================================================
 */
abstract class MaterialBiblioteca {
    protected $id;
    protected $titulo;
    protected $autor;
    private static $contador = 0;

    public function __construct($titulo, $autor) {
        $this->id = ++self::$contador;
        $this->titulo = $titulo;
        $this->autor = $autor;
    }

    public function getId() {
        return $this->id;
    }
    
    public function getTitulo() {
        return $this->titulo;
    }

    public function getAutor() {
        return $this->autor;
    }

    public function setTitulo($titulo) {
        $this->titulo = $titulo;
    }

    public function setAutor($autor) {
        $this->autor = $autor;
    }

    abstract public function getFichaResumida();
}


class Libro extends MaterialBiblioteca {
    
    private $categoria;
    private $estado;

    public function __construct($titulo, $autor, $categoria) {
        parent::__construct($titulo, $autor);
        
        // Propiedades propias de Libro
        $this->categoria = $categoria;
        $this->estado = 'disponible';
    }

    public function getCategoria() {
        return $this->categoria;
    }

    public function setCategoria($categoria) {
        $this->categoria = $categoria;
    }

    public function getEstado() {
        return $this->estado;
    }

    public function setEstado($estado) {
        if ($estado == 'disponible' || $estado == 'prestado') {
            $this->estado = $estado;
            return true;
        }
        return false;
    }

    public function getFichaResumida() {
        return "Libro (ID: {$this->id}): '{$this->titulo}' por {$this->autor}. [{$this->estado}]";
    }
}


/**
 * Clase para gestionar a los usuarios de la biblioteca.
 */
class Usuario {
    private $id;
    private $nombre;
    private $librosPrestados = [];
    private static $contador = 0;

    public function __construct($nombre) {
        $this->id = ++self::$contador;
        $this->nombre = $nombre;
    }

    public function getId() {
        return $this->id;
    }
    
    public function getNombre() {
        return $this->nombre;
    }
    
    public function agregarLibroPrestado($libroId) {
        $this->librosPrestados[] = $libroId;
    }
    
    public function devolverLibroPrestado($libroId) {
        $key = array_search($libroId, $this->librosPrestados);
        if ($key !== false) {
            unset($this->librosPrestados[$key]);
        }
    }
    
    public function getLibrosPrestados() {
        return $this->librosPrestados;
    }
}


/**
 * Clase principal que gestiona toda la biblioteca.
 */
class Biblioteca {
    private $inventario = [];
    private $usuarios = [];
    private $logPrestamos = [];

    public function agregarUsuario($nombre) {
        $usuario = new Usuario($nombre);
        $this->usuarios[$usuario->getId()] = $usuario;
        echo "<p>Sistema: Usuario '{$nombre}' registrado con ID {$usuario->getId()}.</p>";
        return $usuario;
    }

    public function getUsuario($id) {
        return $this->usuarios[$id] ?? null;
    }

    // --- FUNCIONALIDAD: CRUD de Libros ---

    /**
     * 1. AGREGAR (Create)
     */
    public function agregarLibro($titulo, $autor, $categoria) {
        $libro = new Libro($titulo, $autor, $categoria);
        // Usamos el ID del libro como clave en el array para fácil acceso
        $this->inventario[$libro->getId()] = $libro;
        echo "<p>Sistema: Libro '{$titulo}' agregado al inventario con ID {$libro->getId()}.</p>";
        return $libro;
    }

    /**
     * 2. LEER (Read) - Ver inventario completo
     */
    public function getInventario() {
        return $this->inventario;
    }

    /**
     * 3. EDITAR (Update)
     * (Buscamos por ID para ser precisos)
     */
    public function editarLibro($id, $nuevoTitulo, $nuevoAutor, $nuevaCategoria) {
        if (isset($this->inventario[$id])) {
            $libro = $this->inventario[$id];
            $libro->setTitulo($nuevoTitulo);
            $libro->setAutor($nuevoAutor);
            $libro->setCategoria($nuevaCategoria);
            echo "<p>Sistema: Libro ID {$id} actualizado.</p>";
            return true;
        }
        echo "<p>Sistema: Error al editar, libro ID {$id} no encontrado.</p>";
        return false;
    }

    /**
     * 4. ELIMINAR (Delete)
     */
    public function eliminarLibro($id) {
        if (isset($this->inventario[$id])) {
            $titulo = $this->inventario[$id]->getTitulo();
            unset($this->inventario[$id]);
            echo "<p>Sistema: Libro '{$titulo}' (ID {$id}) eliminado.</p>";
            return true;
        }
        echo "<p>Sistema: Error al eliminar, libro ID {$id} no encontrado.</p>";
        return false;
    }

    // --- FUNCIONALIDAD: Búsqueda de Libros ---
    /**
     * Busca libros por título, autor o categoría.
     * @param string $termino El texto a buscar
     * @param string $tipo 'titulo', 'autor', o 'categoria'
     * @return array Un array de objetos Libro que coinciden
     */
    public function buscarLibros($termino, $tipo = 'titulo') {
        $resultados = [];
        $termino = mb_strtolower($termino, 'UTF-8');

        foreach ($this->inventario as $libro) {
            $valor = '';
            switch ($tipo) {
                case 'titulo':
                    $valor = $libro->getTitulo();
                    break;
                case 'autor':
                    $valor = $libro->getAutor();
                    break;
                case 'categoria':
                    $valor = $libro->getCategoria();
                    break;
            }
            if (stripos(mb_strtolower($valor, 'UTF-8'), $termino) !== false) {
                $resultados[] = $libro;
            }
        }
        return $resultados;
    }

    // --- FUNCIONALIDAD: Préstamos de Libros ---
    /**
     * Presta un libro a un usuario.
     */
    public function prestarLibro($libroId, $usuarioId) {
        if (!isset($this->inventario[$libroId])) {
            return "Error: El libro con ID $libroId no existe.";
        }
        if (!isset($this->usuarios[$usuarioId])) {
            return "Error: El usuario con ID $usuarioId no existe.";
        }

        $libro = $this->inventario[$libroId];
        $usuario = $this->usuarios[$usuarioId];

        if ($libro->getEstado() == 'disponible') {
            $libro->setEstado('prestado');
            
            $usuario->agregarLibroPrestado($libroId);
            
            $this->logPrestamos[] = [
                'timestamp' => date('Y-m-d H:i:s'),
                'accion' => 'prestamo',
                'libroId' => $libroId,
                'usuarioId' => $usuarioId
            ];
            
            return "Éxito: '{$libro->getTitulo()}' prestado a {$usuario->getNombre()}.";
        } else {
            return "Error: '{$libro->getTitulo()}' no está disponible (actualmente {$libro->getEstado()}).";
        }
    }

    /**
     * Devuelve un libro a la biblioteca.
     */
    public function devolverLibro($libroId, $usuarioId) {
        if (!isset($this->inventario[$libroId])) {
            return "Error: El libro con ID $libroId no existe.";
        }
        if (!isset($this->usuarios[$usuarioId])) {
            return "Error: El usuario con ID $usuarioId no existe.";
        }

        $libro = $this->inventario[$libroId];
        $usuario = $this->usuarios[$usuarioId];

        if ($libro->getEstado() == 'prestado') {
            $libro->setEstado('disponible');
            $usuario->devolverLibroPrestado($libroId);
            
            $this->logPrestamos[] = [
                'timestamp' => date('Y-m-d H:i:s'),
                'accion' => 'devolucion',
                'libroId' => $libroId,
                'usuarioId' => $usuarioId
            ];
            
            return "Éxito: '{$libro->getTitulo()}' ha sido devuelto por {$usuario->getNombre()}.";
        } else {
            return "Error: '{$libro->getTitulo()}' no estaba registrado como prestado.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Demo Proyecto Bibliotech</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; padding: 20px; background-color: #f4f4f4; }
        h1 { color: #333; border-bottom: 2px solid #2a9d8f; }
        h2 { color: #2a9d8f; }
        h3 { color: #e76f51; }
        code { background-color: #fff; padding: 15px; border-left: 5px solid #2a9d8f; display: block; margin: 10px 0; }
        .success { background-color: #e8f8f5; border-left-color: #1abc9c; padding: 10px; }
        .error { background-color: #fdeded; border-left-color: #e74c3c; padding: 10px; }
    </style>
</head>
<body>
    <h1>🚀 Demo del Proyecto Bibliotech (POO en PHP)</h1>

    <code>
        <?php
        echo "<h2>1. Creando la Biblioteca y Registrando Usuarios</h2>";
        $bibliotech = new Biblioteca();
        
        $user1 = $bibliotech->agregarUsuario("Ana López");
        $user2 = $bibliotech->agregarUsuario("Carlos Mora");
        
        echo "---";

        echo "<h2>2. Agregando Libros (CRUD - Create)</h2>";
        $libro1 = $bibliotech->agregarLibro("Cien Años de Soledad", "Gabriel García Márquez", "Realismo Mágico");
        $libro2 = $bibliotech->agregarLibro("El Señor de los Anillos", "J.R.R. Tolkien", "Fantasía");
        $libro3 = $bibliotech->agregarLibro("1984", "George Orwell", "Distopía");
        $libro4 = $bibliotech->agregarLibro("La Sombra del Viento", "Carlos Ruiz Zafón", "Misterio");
        
        echo "---";

        echo "<h2>3. Inventario Actual (CRUD - Read)</h2>";
        echo "<ul>";
        foreach ($bibliotech->getInventario() as $libro) {
            echo "<li>" . $libro->getFichaResumida() . "</li>";
        }
        echo "</ul>";

        echo "---";

        echo "<h2>4. Editando Libro (CRUD - Update)</h2>";
        echo "<p>Editando libro ID {$libro3->getId()} ('1984')...</p>";
        $bibliotech->editarLibro($libro3->getId(), "1984 (Edición Revisada)", "George Orwell", "Ciencia Ficción / Distopía");
        echo "<li>" . $libro3->getFichaResumida() . "</li>"; // Mostramos el libro actualizado

        echo "---";
        
        echo "<h2>5. Eliminando Libro (CRUD - Delete)</h2>";
        echo "<p>Eliminando libro ID {$libro4->getId()} ('La Sombra del Viento')...</p>";
        $bibliotech->eliminarLibro($libro4->getId());

        echo "<h3>Inventario después de eliminar:</h3>";
        echo "<ul>";
        foreach ($bibliotech->getInventario() as $libro) {
            echo "<li>" . $libro->getFichaResumida() . "</li>";
        }
        echo "</ul>";

        echo "---";

        echo "<h2>6. Funcionalidad: Búsqueda</h2>";
        
        echo "<h3>Buscando por Autor: 'tolkien'</h3>";
        $resultados = $bibliotech->buscarLibros("tolkien", "autor");
        echo "<ul>";
        foreach ($resultados as $libro) {
            echo "<li>" . $libro->getFichaResumida() . "</li>";
        }
        echo "</ul>";
        
        echo "<h3>Buscando por Categoría: 'Distopía'</h3>";
        $resultados = $bibliotech->buscarLibros("Distopía", "categoria");
        echo "<ul>";
        foreach ($resultados as $libro) {
            echo "<li>" . $libro->getFichaResumida() . "</li>";
        }
        echo "</ul>";

        echo "---";

        echo "<h2>7. Funcionalidad: Préstamos</h2>";
        
        echo "<h3>Intento 1: Ana (ID {$user1->getId()}) pide 'Cien Años de Soledad' (ID {$libro1->getId()})</h3>";
        $msg = $bibliotech->prestarLibro($libro1->getId(), $user1->getId());
        echo "<p class='success'>" . $msg . "</p>";
        
        echo "<h3>Intento 2: Carlos (ID {$user2->getId()}) pide el MISMO libro ('Cien Años de Soledad')</h3>";
        $msg = $bibliotech->prestarLibro($libro1->getId(), $user2->getId());
        echo "<p class='error'>" . $msg . "</p>";
        
        echo "<h3>Intento 3: Carlos (ID {$user2->getId()}) pide 'El Señor de los Anillos' (ID {$libro2->getId()})</h3>";
        $msg = $bibliotech->prestarLibro($libro2->getId(), $user2->getId());
        echo "<p class='success'>" . $msg . "</p>";

        echo "---";

        echo "<h2>8. Estado Final del Inventario</h2>";
        echo "<ul>";
        foreach ($bibliotech->getInventario() as $libro) {
            echo "<li>" . $libro->getFichaResumida() . "</li>";
        }
        echo "</ul>";

        echo "---";
        
        echo "<h2>9. Funcionalidad: Devolución</h2>";
        echo "<h3>Ana devuelve 'Cien Años de Soledad'</h3>";
        $msg = $bibliotech->devolverLibro($libro1->getId(), $user1->getId());
        echo "<p class='success'>" . $msg . "</p>";
        
        echo "<h3>Estado del libro devuelto:</h3>";
        echo "<li>" . $libro1->getFichaResumida() . "</li>";

        ?>
    </code>

</body>
</html>