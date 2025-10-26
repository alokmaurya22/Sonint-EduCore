<?php
/**
 * Reusable Data Table Component
 */

function renderDataTable($options = []) {
    $defaults = [
        'id' => 'dataTable',
        'class' => '',
        'columns' => [],
        'data' => [],
        'sortable' => true,
        'searchable' => true,
        'exportable' => false,
        'refreshable' => false,
        'refresh_url' => '',
        'pagination' => true,
        'per_page' => 10,
        'actions' => []
    ];
    
    $config = array_merge($defaults, $options);
    
    echo '<div class="table-responsive">';
    echo '<table id="' . $config['id'] . '" class="data-table table table-hover ' . $config['class'] . '"';
    if ($config['exportable']) echo ' data-export="true"';
    if ($config['refreshable']) echo ' data-refresh="true" data-refresh-url="' . $config['refresh_url'] . '"';
    echo '>';
    
    // Table Header
    echo '<thead>';
    echo '<tr>';
    foreach ($config['columns'] as $column) {
        $sortable = ($config['sortable'] && ($column['sortable'] ?? true)) ? ' data-sortable="true"' : '';
        $class = $column['class'] ?? '';
        echo '<th class="' . $class . '"' . $sortable . '>';
        echo htmlspecialchars($column['title']);
        echo '</th>';
    }
    if (!empty($config['actions'])) {
        echo '<th class="text-center">Actions</th>';
    }
    echo '</tr>';
    echo '</thead>';
    
    // Table Body
    echo '<tbody>';
    if (empty($config['data'])) {
        echo '<tr>';
        echo '<td colspan="' . (count($config['columns']) + (!empty($config['actions']) ? 1 : 0)) . '" class="text-center text-muted py-4">';
        echo '<i class="fas fa-inbox fa-2x mb-2 d-block"></i>';
        echo 'No data available';
        echo '</td>';
        echo '</tr>';
    } else {
        foreach ($config['data'] as $row) {
            echo '<tr>';
            foreach ($config['columns'] as $column) {
                $value = $row[$column['key']] ?? '';
                $class = $column['class'] ?? '';
                
                echo '<td class="' . $class . '">';
                
                // Apply formatting if specified
                if (isset($column['format'])) {
                    switch ($column['format']) {
                        case 'date':
                            echo date('M j, Y', strtotime($value));
                            break;
                        case 'datetime':
                            echo date('M j, Y g:i A', strtotime($value));
                            break;
                        case 'currency':
                            echo '₹' . number_format($value, 2);
                            break;
                        case 'badge':
                            $badgeClass = $column['badge_class'][$value] ?? 'badge-secondary';
                            echo '<span class="badge badge-modern ' . $badgeClass . '">' . htmlspecialchars($value) . '</span>';
                            break;
                        case 'boolean':
                            echo $value ? '<i class="fas fa-check text-success"></i>' : '<i class="fas fa-times text-danger"></i>';
                            break;
                        case 'image':
                            if ($value) {
                                echo '<img src="' . htmlspecialchars($value) . '" alt="Image" class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;">';
                            } else {
                                echo '<div class="bg-light d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">';
                                echo '<i class="fas fa-image text-muted"></i>';
                                echo '</div>';
                            }
                            break;
                        default:
                            echo htmlspecialchars($value);
                    }
                } else {
                    echo htmlspecialchars($value);
                }
                
                echo '</td>';
            }
            
            // Actions column
            if (!empty($config['actions'])) {
                echo '<td class="text-center">';
                echo '<div class="btn-group btn-group-sm">';
                foreach ($config['actions'] as $action) {
                    $url = str_replace('{id}', $row['id'] ?? '', $action['url']);
                    $class = $action['class'] ?? 'btn-outline-primary';
                    $icon = $action['icon'] ?? '';
                    $title = $action['title'] ?? $action['text'];
                    
                    echo '<a href="' . $url . '" class="btn ' . $class . '" title="' . htmlspecialchars($title) . '"';
                    if (isset($action['confirm'])) {
                        echo ' onclick="return confirm(\'' . htmlspecialchars($action['confirm']) . '\')"';
                    }
                    echo '>';
                    if ($icon) {
                        echo '<i class="' . $icon . '"></i>';
                    } else {
                        echo htmlspecialchars($action['text']);
                    }
                    echo '</a>';
                }
                echo '</div>';
                echo '</td>';
            }
            
            echo '</tr>';
        }
    }
    echo '</tbody>';
    
    echo '</table>';
    echo '</div>';
}

function renderSimpleTable($columns, $data, $options = []) {
    $defaults = [
        'class' => 'table-modern',
        'striped' => true,
        'hover' => true,
        'responsive' => true
    ];
    
    $config = array_merge($defaults, $options);
    $tableClass = 'table';
    if ($config['striped']) $tableClass .= ' table-striped';
    if ($config['hover']) $tableClass .= ' table-hover';
    
    if ($config['responsive']) {
        echo '<div class="table-responsive">';
    }
    
    echo '<div class="' . $config['class'] . '">';
    echo '<table class="' . $tableClass . '">';
    
    // Header
    echo '<thead>';
    echo '<tr>';
    foreach ($columns as $column) {
        echo '<th>' . htmlspecialchars($column) . '</th>';
    }
    echo '</tr>';
    echo '</thead>';
    
    // Body
    echo '<tbody>';
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody>';
    
    echo '</table>';
    echo '</div>';
    
    if ($config['responsive']) {
        echo '</div>';
    }
}

function renderTableStats($stats) {
    echo '<div class="row mb-4">';
    foreach ($stats as $stat) {
        echo '<div class="col-md-3 mb-3">';
        renderCard([
            'type' => 'stats',
            'icon' => $stat['icon'],
            'stats' => [
                'number' => $stat['value'],
                'label' => $stat['label'],
                'change' => $stat['change'] ?? null
            ]
        ]);
        echo '</div>';
    }
    echo '</div>';
}
?>