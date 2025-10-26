<?php
/**
 * Reusable Form Components
 */

function renderFormField($options = []) {
    $defaults = [
        'type' => 'text',
        'name' => '',
        'label' => '',
        'value' => '',
        'placeholder' => '',
        'required' => false,
        'class' => '',
        'id' => '',
        'options' => [], // for select fields
        'help' => '',
        'validation' => []
    ];
    
    $config = array_merge($defaults, $options);
    $fieldId = $config['id'] ?: $config['name'];
    $fieldClass = 'form-control-modern';
    if ($config['class']) {
        $fieldClass .= ' ' . $config['class'];
    }
    
    echo '<div class="form-group-modern">';
    
    // Label
    if ($config['label']) {
        echo '<label for="' . $fieldId . '" class="form-label-modern">';
        echo htmlspecialchars($config['label']);
        if ($config['required']) {
            echo ' <span class="text-danger">*</span>';
        }
        echo '</label>';
    }
    
    // Field
    switch ($config['type']) {
        case 'select':
            echo '<select name="' . $config['name'] . '" id="' . $fieldId . '" class="' . $fieldClass . '"';
            if ($config['required']) echo ' required';
            echo '>';
            
            if ($config['placeholder']) {
                echo '<option value="">' . htmlspecialchars($config['placeholder']) . '</option>';
            }
            
            foreach ($config['options'] as $value => $text) {
                $selected = ($value == $config['value']) ? ' selected' : '';
                echo '<option value="' . htmlspecialchars($value) . '"' . $selected . '>';
                echo htmlspecialchars($text);
                echo '</option>';
            }
            echo '</select>';
            break;
            
        case 'textarea':
            echo '<textarea name="' . $config['name'] . '" id="' . $fieldId . '" class="' . $fieldClass . '"';
            if ($config['placeholder']) echo ' placeholder="' . htmlspecialchars($config['placeholder']) . '"';
            if ($config['required']) echo ' required';
            echo ' rows="4">';
            echo htmlspecialchars($config['value']);
            echo '</textarea>';
            break;
            
        case 'file':
            echo '<input type="file" name="' . $config['name'] . '" id="' . $fieldId . '" class="' . $fieldClass . '"';
            if ($config['required']) echo ' required';
            if (isset($config['accept'])) echo ' accept="' . $config['accept'] . '"';
            echo '>';
            break;
            
        case 'checkbox':
            echo '<div class="form-check">';
            echo '<input type="checkbox" name="' . $config['name'] . '" id="' . $fieldId . '" class="form-check-input" value="1"';
            if ($config['value']) echo ' checked';
            if ($config['required']) echo ' required';
            echo '>';
            echo '<label class="form-check-label" for="' . $fieldId . '">';
            echo htmlspecialchars($config['label']);
            echo '</label>';
            echo '</div>';
            break;
            
        default:
            echo '<input type="' . $config['type'] . '" name="' . $config['name'] . '" id="' . $fieldId . '" class="' . $fieldClass . '"';
            if ($config['value']) echo ' value="' . htmlspecialchars($config['value']) . '"';
            if ($config['placeholder']) echo ' placeholder="' . htmlspecialchars($config['placeholder']) . '"';
            if ($config['required']) echo ' required';
            
            // Add validation attributes
            foreach ($config['validation'] as $rule => $value) {
                switch ($rule) {
                    case 'min':
                        echo ' min="' . $value . '"';
                        break;
                    case 'max':
                        echo ' max="' . $value . '"';
                        break;
                    case 'minlength':
                        echo ' minlength="' . $value . '"';
                        break;
                    case 'maxlength':
                        echo ' maxlength="' . $value . '"';
                        break;
                    case 'pattern':
                        echo ' pattern="' . htmlspecialchars($value) . '"';
                        break;
                }
            }
            echo '>';
            break;
    }
    
    // Help text
    if ($config['help']) {
        echo '<div class="form-text text-muted">' . htmlspecialchars($config['help']) . '</div>';
    }
    
    // Validation feedback
    echo '<div class="invalid-feedback-modern"></div>';
    echo '<div class="valid-feedback-modern"></div>';
    
    echo '</div>';
}

function renderFormStart($options = []) {
    $defaults = [
        'action' => '',
        'method' => 'POST',
        'class' => 'form-modern needs-validation',
        'enctype' => '',
        'id' => ''
    ];
    
    $config = array_merge($defaults, $options);
    
    echo '<form';
    if ($config['action']) echo ' action="' . $config['action'] . '"';
    echo ' method="' . $config['method'] . '"';
    if ($config['class']) echo ' class="' . $config['class'] . '"';
    if ($config['enctype']) echo ' enctype="' . $config['enctype'] . '"';
    if ($config['id']) echo ' id="' . $config['id'] . '"';
    echo ' novalidate>';
}

function renderFormEnd($options = []) {
    $defaults = [
        'submit_text' => 'Submit',
        'submit_class' => 'btn-primary-modern',
        'cancel_url' => '',
        'cancel_text' => 'Cancel'
    ];
    
    $config = array_merge($defaults, $options);
    
    echo '<div class="form-group-modern">';
    echo '<button type="submit" class="btn btn-modern ' . $config['submit_class'] . '">';
    echo '<i class="fas fa-save me-2"></i>';
    echo htmlspecialchars($config['submit_text']);
    echo '</button>';
    
    if ($config['cancel_url']) {
        echo ' <a href="' . $config['cancel_url'] . '" class="btn btn-outline-modern ms-2">';
        echo '<i class="fas fa-times me-2"></i>';
        echo htmlspecialchars($config['cancel_text']);
        echo '</a>';
    }
    echo '</div>';
    
    echo '</form>';
}

function renderSearchForm($options = []) {
    $defaults = [
        'action' => '',
        'placeholder' => 'Search...',
        'value' => '',
        'filters' => []
    ];
    
    $config = array_merge($defaults, $options);
    
    echo '<div class="search-form mb-4">';
    echo '<form method="GET" action="' . $config['action'] . '" class="row g-3">';
    
    // Search input
    echo '<div class="col-md-6">';
    echo '<div class="input-group">';
    echo '<span class="input-group-text"><i class="fas fa-search"></i></span>';
    echo '<input type="text" name="search" class="form-control" placeholder="' . htmlspecialchars($config['placeholder']) . '"';
    if ($config['value']) echo ' value="' . htmlspecialchars($config['value']) . '"';
    echo '>';
    echo '</div>';
    echo '</div>';
    
    // Filters
    foreach ($config['filters'] as $filter) {
        echo '<div class="col-md-3">';
        renderFormField($filter);
        echo '</div>';
    }
    
    // Submit button
    echo '<div class="col-md-3">';
    echo '<button type="submit" class="btn btn-primary-modern w-100">';
    echo '<i class="fas fa-search me-2"></i>Search';
    echo '</button>';
    echo '</div>';
    
    echo '</form>';
    echo '</div>';
}
?>