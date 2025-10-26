<?php
/**
 * Reusable Modal Component
 */

function renderModal($options = []) {
    $defaults = [
        'id' => 'modal',
        'title' => 'Modal Title',
        'content' => '',
        'size' => '', // sm, lg, xl
        'centered' => false,
        'scrollable' => false,
        'backdrop' => 'true',
        'keyboard' => 'true',
        'buttons' => []
    ];
    
    $config = array_merge($defaults, $options);
    
    $modalClass = 'modal fade modal-modern';
    $dialogClass = 'modal-dialog';
    
    if ($config['size']) {
        $dialogClass .= ' modal-' . $config['size'];
    }
    if ($config['centered']) {
        $dialogClass .= ' modal-dialog-centered';
    }
    if ($config['scrollable']) {
        $dialogClass .= ' modal-dialog-scrollable';
    }
    
    echo '<div class="' . $modalClass . '" id="' . $config['id'] . '" tabindex="-1"';
    echo ' data-bs-backdrop="' . $config['backdrop'] . '"';
    echo ' data-bs-keyboard="' . $config['keyboard'] . '">';
    echo '<div class="' . $dialogClass . '">';
    echo '<div class="modal-content">';
    
    // Modal Header
    echo '<div class="modal-header">';
    echo '<h5 class="modal-title">' . htmlspecialchars($config['title']) . '</h5>';
    echo '<button type="button" class="btn-close" data-bs-dismiss="modal"></button>';
    echo '</div>';
    
    // Modal Body
    echo '<div class="modal-body">';
    echo $config['content'];
    echo '</div>';
    
    // Modal Footer
    if (!empty($config['buttons'])) {
        echo '<div class="modal-footer">';
        foreach ($config['buttons'] as $button) {
            $class = $button['class'] ?? 'btn-secondary';
            $action = $button['action'] ?? 'data-bs-dismiss="modal"';
            echo '<button type="button" class="btn btn-modern ' . $class . '" ' . $action . '>';
            if (isset($button['icon'])) {
                echo '<i class="' . $button['icon'] . ' me-2"></i>';
            }
            echo htmlspecialchars($button['text']);
            echo '</button>';
        }
        echo '</div>';
    }
    
    echo '</div>';
    echo '</div>';
    echo '</div>';
}

function renderConfirmModal($options = []) {
    $defaults = [
        'id' => 'confirmModal',
        'title' => 'Confirm Action',
        'message' => 'Are you sure you want to proceed?',
        'confirm_text' => 'Confirm',
        'cancel_text' => 'Cancel',
        'confirm_class' => 'btn-danger-modern'
    ];
    
    $config = array_merge($defaults, $options);
    
    renderModal([
        'id' => $config['id'],
        'title' => $config['title'],
        'content' => '<p>' . htmlspecialchars($config['message']) . '</p>',
        'buttons' => [
            [
                'text' => $config['cancel_text'],
                'class' => 'btn-outline-modern',
                'action' => 'data-bs-dismiss="modal"'
            ],
            [
                'text' => $config['confirm_text'],
                'class' => $config['confirm_class'],
                'action' => 'id="confirmButton"'
            ]
        ]
    ]);
}

function renderFormModal($options = []) {
    $defaults = [
        'id' => 'formModal',
        'title' => 'Form',
        'form_action' => '',
        'form_method' => 'POST',
        'fields' => [],
        'submit_text' => 'Save',
        'cancel_text' => 'Cancel'
    ];
    
    $config = array_merge($defaults, $options);
    
    ob_start();
    echo '<form method="' . $config['form_method'] . '" action="' . $config['form_action'] . '" class="needs-validation" novalidate>';
    
    foreach ($config['fields'] as $field) {
        renderFormField($field);
    }
    
    echo '</form>';
    $formContent = ob_get_clean();
    
    renderModal([
        'id' => $config['id'],
        'title' => $config['title'],
        'content' => $formContent,
        'buttons' => [
            [
                'text' => $config['cancel_text'],
                'class' => 'btn-outline-modern',
                'action' => 'data-bs-dismiss="modal"'
            ],
            [
                'text' => $config['submit_text'],
                'class' => 'btn-primary-modern',
                'action' => 'onclick="document.querySelector(\'#' . $config['id'] . ' form\').submit()"'
            ]
        ]
    ]);
}

function renderImageModal($options = []) {
    $defaults = [
        'id' => 'imageModal',
        'title' => 'Image Preview'
    ];
    
    $config = array_merge($defaults, $options);
    
    renderModal([
        'id' => $config['id'],
        'title' => $config['title'],
        'size' => 'lg',
        'centered' => true,
        'content' => '<img id="modalImage" src="" class="img-fluid" alt="Preview">',
        'buttons' => [
            [
                'text' => 'Close',
                'class' => 'btn-outline-modern',
                'action' => 'data-bs-dismiss="modal"'
            ]
        ]
    ]);
}

// JavaScript helper for modals
function renderModalScript() {
    echo '<script>';
    echo 'function showConfirmModal(title, message, callback) {';
    echo '  document.getElementById("confirmModal").querySelector(".modal-title").textContent = title;';
    echo '  document.getElementById("confirmModal").querySelector(".modal-body p").textContent = message;';
    echo '  document.getElementById("confirmButton").onclick = function() {';
    echo '    callback();';
    echo '    bootstrap.Modal.getInstance(document.getElementById("confirmModal")).hide();';
    echo '  };';
    echo '  new bootstrap.Modal(document.getElementById("confirmModal")).show();';
    echo '}';
    
    echo 'function showImageModal(src, title) {';
    echo '  document.getElementById("modalImage").src = src;';
    echo '  if (title) document.getElementById("imageModal").querySelector(".modal-title").textContent = title;';
    echo '  new bootstrap.Modal(document.getElementById("imageModal")).show();';
    echo '}';
    
    echo 'function showFormModal(modalId) {';
    echo '  new bootstrap.Modal(document.getElementById(modalId)).show();';
    echo '}';
    echo '</script>';
}
?>