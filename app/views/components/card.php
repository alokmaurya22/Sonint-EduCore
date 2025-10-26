<?php
/**
 * Reusable Card Component
 * 
 * Usage:
 * include 'components/card.php';
 * renderCard([
 *     'title' => 'Card Title',
 *     'content' => 'Card content here',
 *     'type' => 'modern', // modern, stats
 *     'icon' => 'fas fa-user',
 *     'actions' => ['Edit', 'Delete']
 * ]);
 */

function renderCard($options = []) {
    $defaults = [
        'title' => '',
        'content' => '',
        'type' => 'modern',
        'icon' => '',
        'actions' => [],
        'class' => '',
        'id' => '',
        'stats' => []
    ];
    
    $config = array_merge($defaults, $options);
    $cardClass = 'card-' . $config['type'];
    if ($config['class']) {
        $cardClass .= ' ' . $config['class'];
    }
    
    $cardId = $config['id'] ? 'id="' . $config['id'] . '"' : '';
    
    echo '<div class="' . $cardClass . '" ' . $cardId . '>';
    
    // Card Header
    if ($config['title'] || !empty($config['actions'])) {
        echo '<div class="card-header-modern">';
        if ($config['title']) {
            echo '<h5 class="card-title mb-0">';
            if ($config['icon']) {
                echo '<i class="' . $config['icon'] . ' me-2"></i>';
            }
            echo htmlspecialchars($config['title']);
            echo '</h5>';
        }
        
        if (!empty($config['actions'])) {
            echo '<div class="card-actions">';
            foreach ($config['actions'] as $action) {
                if (is_array($action)) {
                    echo '<a href="' . ($action['url'] ?? '#') . '" class="btn btn-sm ' . ($action['class'] ?? 'btn-outline-light') . '">';
                    if (isset($action['icon'])) {
                        echo '<i class="' . $action['icon'] . ' me-1"></i>';
                    }
                    echo htmlspecialchars($action['text']);
                    echo '</a>';
                } else {
                    echo '<button class="btn btn-sm btn-outline-light">' . htmlspecialchars($action) . '</button>';
                }
            }
            echo '</div>';
        }
        echo '</div>';
    }
    
    // Card Body
    echo '<div class="card-body-modern">';
    
    if ($config['type'] === 'stats' && !empty($config['stats'])) {
        echo '<div class="card-stats">';
        if ($config['icon']) {
            echo '<div class="stat-icon bg-primary text-white">';
            echo '<i class="' . $config['icon'] . '"></i>';
            echo '</div>';
        }
        echo '<div class="stat-number">' . htmlspecialchars($config['stats']['number'] ?? '0') . '</div>';
        echo '<div class="stat-label">' . htmlspecialchars($config['stats']['label'] ?? '') . '</div>';
        if (isset($config['stats']['change'])) {
            $changeClass = $config['stats']['change'] >= 0 ? 'text-success' : 'text-danger';
            $changeIcon = $config['stats']['change'] >= 0 ? 'fa-arrow-up' : 'fa-arrow-down';
            echo '<div class="stat-change ' . $changeClass . '">';
            echo '<i class="fas ' . $changeIcon . ' me-1"></i>';
            echo abs($config['stats']['change']) . '%';
            echo '</div>';
        }
        echo '</div>';
    } else {
        echo $config['content'];
    }
    
    echo '</div>';
    echo '</div>';
}
?>