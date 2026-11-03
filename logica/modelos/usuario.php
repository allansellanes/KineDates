<?php   
namespace KineDates\Logica\Modelos;

use KineDates\Logica\Excepciones\ValidacionException;

abstract class Usuario {
    private $id_usuario;
    private $nombre;
    private $apellido;
    private $correo;
    private $contrasena;
    private $activo;
    private $telefonos;

    //CONSTRUCTOR
    public function __construct($id_usuario, $nombre, $apellido, $correo, $contrasena, $activo = true, $telefonos = array()) {
        $this->id_usuario = $id_usuario;
        $this->activo = $activo;
        $this->telefonos = array();

        //Usamos setters para que las validaciones corran siempre
        $this->setNombre($nombre);
        $this->setApellido($apellido);
        $this->setCorreo($correo);
        $this->setContrasena($contrasena);

        foreach ($telefonos as $telefono) {
            $this->agregarTelefono($telefono);
        }
    }

//MÉTODOS ABSTRACTOS, LAS SUBCLASES INSTANCIAN EL ROL QUE NECESITEN

//Devuelve una de las constantes de la clase Rol, (ejemplo, Rol::PACIENTE)
abstract public function getRol();

//Devuelve un array con constantes de la clase Permiso (ej: array(Permiso::RESERVAR_TURNO))
abstract public function getPermisos();

//GETTERS
public function getId_usuario() {
    return $this->id_usuario;
}
public function getNombre() {
    return $this->nombre;
}
public function getApellido() {
    return $this->apellido;
}
public function getCorreo() {
    return $this->correo;
}
public function getContrasena() {
    return $this->contrasena;
}
public function getActivo() {
    return $this->activo;
}
public function getTelefonos() {
    return $this->telefonos;
}

//SETTERS

//Solo se puede asignar una vez (lo usa el repositorio después de insertar)
public function setId_usuario($id_usuario) {
    if ($this->id_usuario !== null) {
        throw new ValidacionException('el usuario ya tiene un id asignado.');
    }
    if ($id_usuario <= 0) {
        throw new ValidacionException('el id de usuario no es válido.');
    }
    $this->id_usuario = $id_usuario;
}

    public function setNombre($nombre) {
        $this->nombre = $this->validarNombrePropio($nombre, 'nombre');
    }
    public function setApellido($apellido) {
        $this->apellido = $this->validarNombrePropio($apellido, 'apellido');
    }


    public function setCorreo($correo) {
        $correo = mb_strtolower(trim($correo));

        if ($correo === '') {
            throw new ValidacionException('El correo electrónico es obligatorio');
    }
    if (mb_strlen($correo) > 100) {
        throw new ValidacionException('El correo electrónico no puede superar los 100 caracteres.');
        }
    if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidacionException('El correo electrónico no tiene un formato válido.');
        }
        $this->correo = $correo;
    }

    //Recibe SIEMPRE el hash (password_hash), nunca la contraseña en texto plano.
    //El largo mínimo y el hasheo los hace el servicio, antes de crear el objeto.
    public function setContrasena($contrasena) {
        if ($contrasena === '') {
            throw new ValidacionException('La contraseña es obligatoria.');
        }
        if (password_get_info($contrasena)['algo'] === null) {
            throw new ValidacionException('La contraseña debe guardarse como hash, no en texto plano.');
        }
 
        $this->contrasena = $contrasena;
    }
 

        //METODOS PROPIOS DEL USUARIO
    public function getNombreCompleto() {
        return $this->nombre . ' ' . $this->apellido;
    }
 
    public function verificarContrasena($contrasena_plana) {
        return password_verify($contrasena_plana, $this->contrasena);
    }
 
    public function estaActivo() {
        return $this->activo;
    }
 
    public function activar() {
        $this->activo = true;
    }
 
    public function desactivar() {
        $this->activo = false;
    }
 
    //Solo informa si el rol tiene el permiso; quien lo hace cumplir es el servicio
    public function tienePermiso($permiso) {
        return in_array($permiso, $this->getPermisos(), true);
    }
 
    //TELEFONOS
    public function agregarTelefono($telefono) {
        foreach ($this->telefonos as $existente) {
            if ($existente->getNumero() === $telefono->getNumero()) {
                throw new ValidacionException('El usuario ya tiene registrado ese teléfono.');
            }
        }
        $this->telefonos[] = $telefono;
    }
    public function quitarTelefono($numero) {
        $encontrado = false;
        $restantes = array();
        foreach ($this->telefonos as $telefono) {
            if ($telefono->getNumero() === $numero) {
                $encontrado = true;
            } else {
                $restantes[] = $telefono;
            }
        }
        if (!$encontrado) {
            throw new ValidacionException('El usuario no tiene ese teléfono.');
        }
        $this->telefonos = $restantes;
    }
    //VALIDADOR PRIVADO, ayuda a las validaciones a nivel de usuario.
    private function validarNombrePropio($valor, $campo) {
        $limpio = preg_replace('/\s+/u', ' ', trim($valor));
        if ($limpio === null) {
            throw new ValidacionException("El $campo contiene caracteres no válidos.");
        }
        if ($limpio === '') {
            throw new ValidacionException("El $campo es obligatorio.");
        }
        if (mb_strlen($limpio) > 50) {
            throw new ValidacionException("El $campo no puede superar los 50 caracteres.");
        }
        if (!preg_match('/^\p{L}[\p{L} \'-]*$/u', $limpio)) {
            throw new ValidacionException("El $campo solo puede tener letras, espacios, apóstrofes y guiones.");
        }
        return $limpio;
    }
}












?>