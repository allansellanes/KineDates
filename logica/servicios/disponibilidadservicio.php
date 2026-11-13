<?php

//El namespace tiene que coincidir con la carpeta: logica/servicios/
namespace KineDates\Logica\Servicios;

use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Interfaces\IDisponibilidadServicio;
use KineDates\Logica\Modelos\Disponibilidad;
use KineDates\Logica\Modelos\Permiso;
use KineDates\Logica\Modelos\Usuario;
use KineDates\Persistencia\Interfaces\IDisponibilidadRepositorio;

//Reglas de la disponibilidad horaria (modulo 3).
//La entidad valida dia, horas y duracion; aca se controla el permiso, que sea del profesional y que no se superponga.
class DisponibilidadServicio implements IDisponibilidadServicio {

    private IDisponibilidadRepositorio $repositorio;

    public function __construct(IDisponibilidadRepositorio $repositorio) {
        $this->repositorio = $repositorio;
    }

    public function registrarDisponibilidad(Usuario $actor, int $dia_semana, string $hora_inicio, string $hora_fin, int $duracion_turno): Disponibilidad {
        $this->exigirProfesionalActivo($actor);

        //Al crear el objeto la entidad valida los datos
        $disponibilidad = new Disponibilidad(null, $dia_semana, $hora_inicio, $hora_fin, $duracion_turno, $actor->getId_usuario());

        $this->controlarSuperposicion($disponibilidad, null);

        $this->repositorio->guardar($disponibilidad);
        return $disponibilidad;
    }

    public function modificarDisponibilidad(Usuario $actor, int $id_disponibilidad, int $dia_semana, string $hora_inicio, string $hora_fin, int $duracion_turno): void {
        $this->exigirProfesionalActivo($actor);

        $disponibilidad = $this->obtenerPropia($actor, $id_disponibilidad);
        $disponibilidad->setDia_semana($dia_semana);
        $disponibilidad->setHorario($hora_inicio, $hora_fin, $duracion_turno);

        $this->controlarSuperposicion($disponibilidad, $id_disponibilidad);

        $this->repositorio->actualizar($disponibilidad);
    }

    public function eliminarDisponibilidad(Usuario $actor, int $id_disponibilidad): void {
        $this->exigirProfesionalActivo($actor);

        $this->obtenerPropia($actor, $id_disponibilidad);
        $this->repositorio->eliminar($id_disponibilidad);
    }

    //Las ve el propio profesional, o un paciente que quiere reservar
    public function listarDisponibilidades(Usuario $actor, int $id_profesional): array {
        $es_el_profesional = $actor->tienePermiso(Permiso::GESTIONAR_DISPONIBILIDAD) && $actor->getId_usuario() === $id_profesional;

        if (!$es_el_profesional && !$actor->tienePermiso(Permiso::CONSULTAR_DISPONIBILIDAD)) {
            throw new ValidacionException('No tenés permiso para ver la disponibilidad.');
        }

        return $this->repositorio->listarPorProfesional($id_profesional);
    }

    //AUXILIARES PRIVADOS
    private function exigirProfesionalActivo(Usuario $actor): void {
        if (!$actor->tienePermiso(Permiso::GESTIONAR_DISPONIBILIDAD)) {
            throw new ValidacionException('No tenés permiso para gestionar la disponibilidad.');
        }
        if (!$actor->estaActivo()) {
            throw new ValidacionException('Tu cuenta está desactivada.');
        }
    }

    //Un profesional solo puede tocar sus propias disponibilidades
    private function obtenerPropia(Usuario $actor, int $id_disponibilidad): Disponibilidad {
        $disponibilidad = $this->repositorio->buscarPorId($id_disponibilidad);

        if ($disponibilidad === null) {
            throw new ValidacionException('La disponibilidad no existe.');
        }
        if ($disponibilidad->getId_profesional() !== $actor->getId_usuario()) {
            throw new ValidacionException('No podés modificar la disponibilidad de otro profesional.');
        }
        return $disponibilidad;
    }

    //Compara contra las demas del profesional (ignorando la que se esta modificando)
    private function controlarSuperposicion(Disponibilidad $nueva, ?int $ignorar_id): void {
        foreach ($this->repositorio->listarPorProfesional($nueva->getId_profesional()) as $existente) {
            if ($ignorar_id !== null && $existente->getId_disponibilidad() === $ignorar_id) {
                continue;
            }
            if ($nueva->seSuperponeCon($existente)) {
                throw new ValidacionException('Se superpone con otra disponibilidad del ' . $existente->getNombreDia() . ' (' . $existente->getHora_inicio() . ' a ' . $existente->getHora_fin() . ').');
            }
        }
    }

}