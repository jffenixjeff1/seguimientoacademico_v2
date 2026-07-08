<?php
namespace local_seguimientoacademico_v2\local\snapshot;

defined('MOODLE_INTERNAL') || die();

class status_calculator {

    public static function calc_status(
        bool $hasaccess,
        int $daysinactive,
        int $inactive_days,
        $rda1grade,
        $rda2grade,
        $rda3grade,
        int $course_total_activities,
        int $studentdone
    ): string {

        // Si el estudiante nunca ingresó al curso, alerta roja.
        if (!$hasaccess) {
            return 'red';
        }

        // Si supera los días configurados de inactividad, alerta roja.
        if ($daysinactive > $inactive_days) {
            return 'red';
        }

        $rdas = [];
        foreach ([$rda1grade, $rda2grade, $rda3grade] as $grade) {
            if ($grade !== null && $grade !== '') {
                $rdas[] = (float)$grade;
            }
        }

        /*
         * Escala RDA sobre 50:
         * 45 a 50       = verde
         * 40 a 44.99    = amarillo
         * 0 a 39.99     = rojo
         *
         * Si existe al menos un RDA rojo, todo el curso queda rojo.
         * Si no hay rojo pero existe un RDA amarillo, queda amarillo.
         * Solo queda verde si todos los RDA evaluados están entre 45 y 50.
         */
        if (!empty($rdas)) {
            $hasyellow = false;

            foreach ($rdas as $grade) {
                // Nota inconsistente: una RDA no debería pasar de 50.
                if ($grade > 50.0) {
                    return 'red';
                }

                // Menor a 40 se considera alerta roja.
                if ($grade < 40.0) {
                    return 'red';
                }

                // De 40 a 44.99 se considera alerta amarilla.
                if ($grade >= 40.0 && $grade < 45.0) {
                    $hasyellow = true;
                }
            }

            if ($hasyellow) {
                return 'yellow';
            }

            return 'green';
        }

        /*
         * Si no existen RDA registrados, se usa el avance de actividades.
         */
        if ($course_total_activities > 0) {
            $ratio = $studentdone / $course_total_activities;

            if ($ratio <= 0.2) {
                return 'red';
            }

            if ($ratio < 1.0) {
                return 'yellow';
            }

            return 'green';
        }

        // Si no hay RDA ni actividades calificadas, se deja como amarillo.
        return 'yellow';
    }
}