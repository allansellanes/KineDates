<?php

//El namespace tiene que coincidir con la carpeta: logica/servicios/
namespace KineDates\Logica\Servicios;

use KineDates\Factory\UsuarioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Interfaces\IProfesionalServicio;
use KineDates\Logica\Modelos\Permiso;
use KineDates\Logica\Modelos\Profesional;
use KineDates\Logica\Modelos\Rol;
use KineDates\Logica\Modelos\Telefono;
use KineDates\Logica\Modelos\Usuario;
use KineDates\Persistencia\Interfaces\IEspecialidadRepositorio;
use KineDates\Persistencia\Interfaces\IProfesionalRepositorio;
use KineDates\Persistencia\Interfaces\IUsuarioRepositorio;

//Reglas de la gestion de profesionales (modulo 2).
//Un profesional es un usuario: se guarda y se busca con el repositorio de usuarios.
class ProfesionalServicio implements IProfesionalServicio {

    private IUsuarioRepositorio $usuarios;
    private IProfesionalRepositorio $profesionales;
    private IEspecialidadRepositorio $especialidades;

    public function __construct(IUsuarioRepositorio $usuarios, IProfesionalRepositorio $profesionales, IEspecialidadRepositorio $especialidades) {
        $this->usuarios = $usuarios;
        $this->profesionales = $profesionales;
        $this->especialidades = $especialidades;
    }

    public function registrarProfesional(Usuario $actor, string $nombre, string $apellido, string $correo, string $contrasena, string $telefono, string $matricula, ?string $descripcion, array $ids_especialidades): Profesional {
        $this->exigirPermiso($actor, Permiso::GESTIONAR_PROFESIONALES);

        PoliticaContrasena::validar($contrasena);
        $especialidades = $this->cargarEspecialidades($ids_especialidades);

        //La Factory crea el Profesional y la entidad valida todos sus datos
        $profesional = UsuarioFactory::crearUsuario(Rol::PROFESIONAL, array(
            'nombre' => $nombre,
            'apellido' => $apellido,
            'correo' => $correo,
            'contrasena' => password_hash($contrasena, PASSWORD_DEFAULT),
            'activo' => true,
            'telefonos' => array(new Telefono(null, $telefono)),
            'matricula' => $matricula,
            'descripcion' => $descripcion,
            'especialidades' => $especialidades
        ));

        if ($this->usuarios->existeCorreo($profesional->getCorreo())) {
            throw new ValidacionException('Ya existe una cuenta con ese correo electrónico.');
        }
        if ($this->profesionales->existeMatricula($profesional->getMatricula())) {
            throw new ValidacionException('Ya existe un profesional con esa matrícula.');
        }

        $this->usuarios->guardar($profesional);
        return $profesional;
    }

    public function modificarProfesional(Usuario $actor, int $id_profesional, string $matricula, ?string $descripcion, array $ids_especialidades): void {
        $this->exigirPermiso($actor, Permiso::GESTIONAR_PROFESIONALES);

        $profesional = $this->obtener($id_profesional);
        $especialidades = $this->cargarEspecialidades($ids_especialidades);

        $profesional->setMatricula($matricula);
        $profesional->setDescripcion($descripcion);

        if ($this->profesionales->existeMatricula($profesional->getMatricula(), $id_profesional)) {
            throw new ValidacionException('Ya existe otro profesional con esa matrícula.');
        }

        //Se dejan exactamente las especialidades elegidas: se quitan las actuales y se agregan las nuevas
        foreach ($profesional->getEspecialidades() as $actual) {
            $profesional->quitarEspecialidad($actual->getNombre());
        }
        foreach ($especialidades as $especialidad) {
            $profesional->agregarEspecialidad($especialidad);
        }

        $this->usuarios->actualizar($profesional);
    }

    public function listarProfesionales(Usuario $actor, ?int $id_especialidad = null): array {
        if (!$actor->tienePermiso(Permiso::CONSULTAR_PROFESIONALES) && !$actor->tienePermiso(Permiso::GESTIONAR_PROFESIONALES)) {
            throw new ValidacionException('No tenés permiso para ver los profesionales.');
        }

        if ($id_especialidad === null) {
            return $this->profesionales->listarActivos();
        }
        return $this->profesionales->listarPorEspecialidad($id_especialidad);
    }

    public function buscarProfesional(Usuario $actor, int $id_profesional): ?Profesional {
        if (!$actor->tienePermiso(Permiso::CONSULTAR_PROFESIONALES) && !$actor->tienePermiso(Permiso::GESTIONAR_PROFESIONALES)) {
            throw new ValidacionException('No tenés permiso para ver los profesionales.');
        }

        $usuario = $this->usuarios->buscarPorId($id_profesional);
        return $usuario instanceof Profesional ? $usuario : null;
    }

    //AUXILIARES PRIVADOS
    private function exigirPermiso(Usuario $actor, string $permiso): void {
        if (!$actor->tienePermiso($permiso)) {
            throw new ValidacionException('No tenés permiso para realizar esta acción.');
        }
    }

    private function obtener(int $id_profesional): Profesional {
        $usuario = $this->usuarios->buscarPorId($id_profesional);
        if (!($usuario instanceof Profesional)) {
            throw new ValidacionException('El profesional no existe.');
        }
        return $usuario;
    }

    //Pasa los id elegidos a objetos Especialidad. Tiene que haber al menos una y todas tienen que existir y estar activas.
    private function cargarEspecialidades(array $ids_especialidades): array {
        if (count($ids_especialidades) === 0) {
            throw new ValidacionException('Elegí al menos una especialidad.');
        }

        $especialidades = array();
        foreach ($ids_especialidades as $id) {
            $especialidad = $this->especialidades->buscarPorId((int)$id);

            if ($especialidad === null) {
                throw new ValidacionException('Una de las especialidades elegidas no existe.');
            }
            if (!$especialidad->estaActiva()) {
                throw new ValidacionException('La especialidad "' . $especialidad->getNombre() . '" está desactivada.');
            }
            $especialidades[] = $especialidad;
        }
        return $especialidades;
    }

}