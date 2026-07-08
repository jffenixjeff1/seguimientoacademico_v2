<?php
namespace local_seguimientoacademico_v2\local\snapshot;

defined('MOODLE_INTERNAL') || die();

class rda_repository {

    public static function get_rda_grade_map(string $nrc, array $userids, array $usermap): array {
        global $DB;

        $map = [];
        foreach ($userids as $userid) {
            $map[(int)$userid] = [
                'rda1_grade' => null,
                'rda2_grade' => null,
                'rda3_grade' => null,
            ];
        }

        $nrc = trim($nrc);
        if ($nrc === '' || empty($userids)) {
            return $map;
        }

        $cedulas = [];
        $bannerids = [];

        foreach ($userids as $userid) {
            $cedula = trim((string)($usermap[$userid]['cedula'] ?? ''));
            $bannerid = trim((string)($usermap[$userid]['bannerid'] ?? ''));

            if ($bannerid !== '') {
                $bannerids[$bannerid] = $bannerids[$bannerid] ?? $bannerid;
            }

            if ($cedula !== '') {
                $cedulas[$cedula] = $cedulas[$cedula] ?? $cedula;
            }
        }

        if (empty($bannerids) && empty($cedulas)) {
            return $map;
        }

        $params = ['nrc' => $nrc];
        $whereparts = [];

        if (!empty($bannerids)) {
            list($inban, $pban) = $DB->get_in_or_equal(array_values($bannerids), SQL_PARAMS_NAMED, 'ban');
            $whereparts[] = "m.bannerid $inban";
            $params = array_merge($params, $pban);
        }

        if (!empty($cedulas)) {
            list($inced, $pced) = $DB->get_in_or_equal(array_values($cedulas), SQL_PARAMS_NAMED, 'ced');
            $whereparts[] = "m.cedula $inced";
            $params = array_merge($params, $pced);
        }

        if (empty($whereparts)) {
            return $map;
        }

        $whereidentity = '(' . implode(' OR ', $whereparts) . ')';

        $sql = "SELECT m.id,
                       m.cedula,
                       m.bannerid,
                       m.rda,
                       m.nota_obtenida,
                       m.timemodified
                  FROM {local_migrarnotaseva} m
                 WHERE m.nrc = :nrc
                   AND $whereidentity
              ORDER BY m.timemodified DESC, m.id DESC";

        $rows = $DB->get_records_sql($sql, $params);

        $seen = [];

        foreach ($rows as $row) {
            $rda = trim((string)$row->rda);
            $nota = ($row->nota_obtenida === null || $row->nota_obtenida === '')
                ? null
                : (float)$row->nota_obtenida;

            $keys = [];
            $bannerid = trim((string)$row->bannerid);
            $cedula = trim((string)$row->cedula);

            if ($bannerid !== '') {
                $keys[] = 'BAN:' . $bannerid;
            }
            if ($cedula !== '') {
                $keys[] = 'CED:' . $cedula;
            }

            foreach ($keys as $key) {
                if (!isset($seen[$key])) {
                    $seen[$key] = [];
                }

                if ($rda === 'RDA 1' && !array_key_exists('rda1_grade', $seen[$key])) {
                    $seen[$key]['rda1_grade'] = $nota;
                } else if ($rda === 'RDA 2' && !array_key_exists('rda2_grade', $seen[$key])) {
                    $seen[$key]['rda2_grade'] = $nota;
                } else if ($rda === 'RDA 3' && !array_key_exists('rda3_grade', $seen[$key])) {
                    $seen[$key]['rda3_grade'] = $nota;
                }
            }
        }

        foreach ($userids as $userid) {
            $bannerid = trim((string)($usermap[$userid]['bannerid'] ?? ''));
            $cedula   = trim((string)($usermap[$userid]['cedula'] ?? ''));

            if ($bannerid !== '' && !empty($seen['BAN:' . $bannerid])) {
                $map[(int)$userid] = array_merge($map[(int)$userid], $seen['BAN:' . $bannerid]);
            } else if ($cedula !== '' && !empty($seen['CED:' . $cedula])) {
                $map[(int)$userid] = array_merge($map[(int)$userid], $seen['CED:' . $cedula]);
            }
        }

        return $map;
    }
}