<?php
/**
 * ============================================================================
 * PAGINACIÓN
 * ============================================================================
 * Archivo: includes/pagination.php
 * Descripción: Clase para manejar paginación
 * Uso: $paginator = new Paginator($total_registros, $registros_por_pagina);
 * ============================================================================
 */

class Paginator {
    
    /**
     * Total de registros
     */
    private $total_registros;
    
    /**
     * Registros por página
     */
    private $registros_por_pagina;
    
    /**
     * Página actual
     */
    private $pagina_actual;
    
    /**
     * Total de páginas
     */
    private $total_paginas;
    
    /**
     * Constructor
     * @param int $total_registros Total de registros
     * @param int $registros_por_pagina Registros por página (default: 10)
     * @param int $pagina_actual Página actual (default: 1)
     */
    public function __construct($total_registros, $registros_por_pagina = 10, $pagina_actual = 1) {
        $this->total_registros = (int)$total_registros;
        $this->registros_por_pagina = (int)$registros_por_pagina;
        $this->pagina_actual = max(1, (int)$pagina_actual);
        $this->total_paginas = ceil($this->total_registros / $this->registros_por_pagina);
        
        // Validar página actual
        if ($this->pagina_actual > $this->total_paginas && $this->total_paginas > 0) {
            $this->pagina_actual = $this->total_paginas;
        }
    }
    
    /**
     * Obtiene el OFFSET para la query SQL
     * @return int OFFSET
     */
    public function obtener_offset() {
        return ($this->pagina_actual - 1) * $this->registros_por_pagina;
    }
    
    /**
     * Obtiene el LIMIT para la query SQL
     * @return int LIMIT
     */
    public function obtener_limit() {
        return $this->registros_por_pagina;
    }
    
    /**
     * Obtiene la página actual
     * @return int Página actual
     */
    public function obtener_pagina_actual() {
        return $this->pagina_actual;
    }
    
    /**
     * Obtiene total de páginas
     * @return int Total de páginas
     */
    public function obtener_total_paginas() {
        return $this->total_paginas;
    }
    
    /**
     * Obtiene total de registros
     * @return int Total de registros
     */
    public function obtener_total_registros() {
        return $this->total_registros;
    }
    
    /**
     * Verifica si hay página anterior
     * @return bool
     */
    public function tiene_pagina_anterior() {
        return $this->pagina_actual > 1;
    }
    
    /**
     * Verifica si hay página siguiente
     * @return bool
     */
    public function tiene_pagina_siguiente() {
        return $this->pagina_actual < $this->total_paginas;
    }
    
    /**
     * Obtiene número de página anterior
     * @return int
     */
    public function obtener_pagina_anterior() {
        return max(1, $this->pagina_actual - 1);
    }
    
    /**
     * Obtiene número de página siguiente
     * @return int
     */
    public function obtener_pagina_siguiente() {
        return min($this->total_paginas, $this->pagina_actual + 1);
    }
    
    /**
     * Obtiene rango de páginas a mostrar
     * @param int $rango Número de páginas a lado de actual (default: 2)
     * @return array Array con números de página
     */
    public function obtener_paginas_proximales($rango = 2) {
        $inicio = max(1, $this->pagina_actual - $rango);
        $fin = min($this->total_paginas, $this->pagina_actual + $rango);
        
        $paginas = array();
        for ($i = $inicio; $i <= $fin; $i++) {
            $paginas[] = $i;
        }
        
        return $paginas;
    }
    
    /**
     * Obtiene HTML de paginación Bootstrap
     * @param string $url_base URL base (sin parámetro pagina)
     * @param array $parametros_extra Parámetros adicionales a mantener
     * @return string HTML de paginación
     */
    public function obtener_html($url_base, $parametros_extra = array()) {
        if ($this->total_paginas <= 1) {
            return '';
        }
        
        $html = '<nav aria-label="Paginación"><ul class="pagination">';
        
        // Botón anterior
        if ($this->tiene_pagina_anterior()) {
            $pagina = $this->obtener_pagina_anterior();
            $params = array_merge($parametros_extra, array('pagina' => $pagina));
            $url = $url_base . '?' . http_build_query($params);
            $html .= '<li class="page-item"><a class="page-link" href="' . $url . '">← Anterior</a></li>';
        } else {
            $html .= '<li class="page-item disabled"><span class="page-link">← Anterior</span></li>';
        }
        
        // Página 1 (si no está en rango)
        if (!in_array(1, $this->obtener_paginas_proximales())) {
            $params = array_merge($parametros_extra, array('pagina' => 1));
            $url = $url_base . '?' . http_build_query($params);
            $html .= '<li class="page-item"><a class="page-link" href="' . $url . '">1</a></li>';
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        
        // Páginas próximas
        foreach ($this->obtener_paginas_proximales() as $pagina) {
            $activa = ($pagina == $this->pagina_actual) ? 'active' : '';
            $params = array_merge($parametros_extra, array('pagina' => $pagina));
            $url = $url_base . '?' . http_build_query($params);
            $html .= '<li class="page-item ' . $activa . '"><a class="page-link" href="' . $url . '">' . $pagina . '</a></li>';
        }
        
        // Última página (si no está en rango)
        if (!in_array($this->total_paginas, $this->obtener_paginas_proximales()) && $this->total_paginas > 0) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $params = array_merge($parametros_extra, array('pagina' => $this->total_paginas));
            $url = $url_base . '?' . http_build_query($params);
            $html .= '<li class="page-item"><a class="page-link" href="' . $url . '">' . $this->total_paginas . '</a></li>';
        }
        
        // Botón siguiente
        if ($this->tiene_pagina_siguiente()) {
            $pagina = $this->obtener_pagina_siguiente();
            $params = array_merge($parametros_extra, array('pagina' => $pagina));
            $url = $url_base . '?' . http_build_query($params);
            $html .= '<li class="page-item"><a class="page-link" href="' . $url . '">Siguiente →</a></li>';
        } else {
            $html .= '<li class="page-item disabled"><span class="page-link">Siguiente →</span></li>';
        }
        
        $html .= '</ul></nav>';
        
        return $html;
    }
    
    /**
     * Obtiene información de paginación en texto
     * @return string Texto informativo (ej: "Mostrando 1-10 de 50")
     */
    public function obtener_info_texto() {
        if ($this->total_registros == 0) {
            return "No hay registros";
        }
        
        $desde = $this->obtener_offset() + 1;
        $hasta = min($this->obtener_offset() + $this->registros_por_pagina, $this->total_registros);
        
        return "Mostrando " . $desde . "-" . $hasta . " de " . $this->total_registros . " registros";
    }
}

?>
