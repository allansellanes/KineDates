<?php

//El namespace tiene que coincidir con la carpeta: logica/servicios/
namespace KineDates\Logica\Servicios;

use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Interfaces\IEspecialidadServicio;
use KineDates\Logica\Modelos\Especialidad;
use KineDates\Logica\Modelos\Permiso;
use KineDates\Logica\Modelos\Usuario;
use KineDates\Persistencia\Interfaces\IEspecialidadRepositorio;

//Reglas de la gestion de especialidades (modulo 2).
//La entidad valida el formato de los datos; aca se controla el permiso y que el nombre no se repita.
class EspecialidadServicio implements IEspecialidadServicio {

    private IEspecialidadRepositorio $repositorio;

    public function __construct(IEspecialidadRepositorio $repositorio) {
        $this->repositorio = $repositorio;
    }

    public function registrarEspecialidad(Usuario $actor, string $nombre, ?string $descripcion): Especialidad {
        $this->exigirPermiso($actor, Permiso::GESTIONAR_ESPECIALIDADES);

        //Al crear el objeto la entidad valida nombre y descripcion
        $especialidad = new Especialidad(null, $nombre, $descripcion, $actor->getId_usuario(), true);

        if ($this->repositorio->existeNombre($especialidad->getNombre())) {
            throw new ValidacionException('Ya existe una especialidad con ese nombre.');
        }

        $this->repositorio->guardar($especialidad);
        return $especialidad;
    }

    public function modificarEspecialidad(Usuario $actor, int $id_especialidad, string $nombre, ?string $descripcion): void {
        $this->exigirPermiso($actor, Permiso::GESTIONAR_ESPECIALIDADES);

        $especialidad = $this->obtener($id_especialidad);
        $especialidad->setNombre($nombre);
        $especialidad->setDescripcion($descripcion);

        if ($this->repositorio->existeNombre($especialidad->getNombre(), $id_especialidad)) {
            throw new ValidacionException('Ya existe otra especialidad con ese nombre.');
        }

        $this->repositorio->actualizar($especialidad);
    }

    public function activarEspecialidad(Usuario $actor, int $id_especialidad): void {
        $this->exigirPermiso($actor, Permiso::GESTIONAR_ESPECIALIDADES);

        $especialidad = $this->obtener($id_especialidad);
        $especialidad->activar();
        $this->repositorio->actualizar($especialidad);
    }

    public function desactivarEspecialidad(Usuario $actor, int $id_especialidad): void {
        $this->exigirPermiso($actor, Permiso::GESTIONAR_ESPECIALIDADES);

        $especialidad = $this->obtener($id_especialidad);
        $especialidad->desactivar();
        $this->repositorio->actualizar($especialidad);
    }

    //El administrador ve todas; quien solo puede consultar (paciente) ve las activas
    public function listarEspecialidades(Usuario $actor): array {
        if ($actor->tienePermiso(Permiso::GESTIONAR_ESPECIALIDADES)) {
            return $this->repositorio->listar();
        }
        $this->exigirPermiso($actor, Permiso::CONSULTAR_ESPECIALIDADES);
        return $this->repositorio->listarActivas();
    }

    public function buscarEspecialidad(Usuario $actor, int $id_especialidad): ?Especialidad {
        $puede_gestionar = $actor->tienePermiso(Permiso::GESTIONAR_ESPECIALIDADES);
        if (!$puede_gestionar) {
            $this->exigirPermiso($actor, Permiso::CONSULTAR_ESPECIALIDADES);
        }

        $especialidad = $this->repositorio->buscarPorId($id_especialidad);

        //Quien no gestiona no ve las desactivadas
        if ($especialidad !== null && !$especialidad->estaActiva() && !$puede_gestionar) {
            return null;
        }
        return $especialidad;
    }

    //AUXILIARES PRIVADOS
    private function exigirPermiso(Usuario $actor, string $permiso): void {
        if (!$actor->tienePermiso($permiso)) {
            throw new ValidacionException('No tenés permiso para realizar esta acción.');
        }
    }

    private function obtener(int $id_especialidad): Especialidad {
        $especialidad = $this->repositorio->buscarPorId($id_especialidad);
        if ($especialidad === null) {
            throw new ValidacionException('La especialidad no existe.');
        }
        return $especialidad;
    }

}