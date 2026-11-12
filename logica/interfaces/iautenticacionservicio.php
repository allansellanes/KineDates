<?php
namespace KineDates\Logica\Interfaces;

use KineDates\Logica\Modelos\Paciente;
use KineDates\Logica\Modelos\Usuario;

//Contrato del registro, inicio y cierre de sesion (modulo 1: RF 001-01, 001-02 y 001-03).
//Los datos invalidos lanzan ValidacionException (su mensaje se le puede mostrar al usuario).
interface IAutenticacionServicio {

    //Crea una cuenta nueva con rol paciente. Controla el correo unico y el largo de la contraseña,
    //y guarda la contraseña hasheada.
    public function registrarPaciente(string $nombre, string $apellido, string $correo, string $contrasena, string $telefono): Paciente;

    //Devuelve el usuario si el correo existe, la contraseña coincide y la cuenta esta activa.
    //Si no, devuelve null (sin decir cual de las tres cosas fallo).
    public function iniciarSesion(string $correo, string $contrasena): ?Usuario;

    //Devuelve el usuario que tiene la sesion abierta, o null si no hay sesion (o si la cuenta ya no esta activa).
    public function obtenerUsuarioActual(): ?Usuario;

    //Cierra la sesion activa
    public function cerrarSesion(): void;

}