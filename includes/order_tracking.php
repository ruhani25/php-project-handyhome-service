<?php

function ensure_order_status_history_table() {
    global $conn;
    static $initialized = null;

    if($initialized !== null) {
        return $initialized;
    }

    $history_table_query = "CREATE TABLE IF NOT EXISTS order_status_history (
        id INT PRIMARY KEY AUTO_INCREMENT,
        order_id INT NOT NULL,
        previous_status ENUM('pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'refunded') DEFAULT NULL,
        new_status ENUM('pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'refunded') NOT NULL,
        changed_by INT NOT NULL,
        change_note TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_order (order_id),
        INDEX idx_changed_by (changed_by),
        INDEX idx_new_status (new_status)
    )";

    $initialized = mysqli_query($conn, $history_table_query) ? true : false;

    return $initialized;
}

function get_order_tracking_stages() {
    return array(
        'pending' => array('label' => 'Pending', 'description' => 'Waiting for provider confirmation', 'icon' => 'fa-hourglass-start'),
        'confirmed' => array('label' => 'Confirmed', 'description' => 'Provider accepted the order', 'icon' => 'fa-circle-check'),
        'in_progress' => array('label' => 'In Progress', 'description' => 'The service is being worked on', 'icon' => 'fa-spinner'),
        'completed' => array('label' => 'Completed', 'description' => 'Service completed successfully', 'icon' => 'fa-flag-checkered'),
        'cancelled' => array('label' => 'Cancelled', 'description' => 'Order was cancelled', 'icon' => 'fa-ban'),
        'refunded' => array('label' => 'Refunded', 'description' => 'Payment has been refunded', 'icon' => 'fa-rotate-left')
    );
}

function order_status_label($status) {
    $stages = get_order_tracking_stages();
    return isset($stages[$status]) ? $stages[$status]['label'] : ucwords(str_replace('_', ' ', $status));
}

function order_status_badge_class($status) {
    switch($status) {
        case 'confirmed':
            return 'bg-info';
        case 'in_progress':
            return 'bg-primary';
        case 'completed':
            return 'bg-success';
        case 'cancelled':
        case 'refunded':
            return 'bg-danger';
        default:
            return 'bg-warning text-dark';
    }
}

function order_status_progress_percent($status) {
    switch($status) {
        case 'pending':
            return 20;
        case 'confirmed':
            return 45;
        case 'in_progress':
            return 75;
        case 'completed':
        case 'cancelled':
        case 'refunded':
            return 100;
        default:
            return 0;
    }
}

function order_status_stage_index($status) {
    $ordered_statuses = array('pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'refunded');
    $index = array_search($status, $ordered_statuses, true);
    return $index === false ? 0 : $index;
}

function fetch_order_status_history($order_id) {
    global $conn;
    $order_id = (int)$order_id;

    ensure_order_status_history_table();

    $history_query = "SELECT h.*, u.full_name AS changed_by_name, u.user_type AS changed_by_role
                      FROM order_status_history h
                      LEFT JOIN users u ON h.changed_by = u.id
                      WHERE h.order_id = $order_id
                      ORDER BY h.created_at ASC, h.id ASC";

    return mysqli_query($conn, $history_query);
}

function record_order_status_change($order_id, $previous_status, $new_status, $changed_by, $note = '') {
    global $conn;

    if(!ensure_order_status_history_table()) {
        return false;
    }

    $order_id = (int)$order_id;
    $changed_by = (int)$changed_by;
    $previous_status = $previous_status ? mysqli_real_escape_string($conn, $previous_status) : '';
    $new_status = mysqli_real_escape_string($conn, $new_status);
    $note = mysqli_real_escape_string($conn, trim($note));
    $previous_status_value = $previous_status !== '' ? "'{$previous_status}'" : 'NULL';
    $note_value = $note !== '' ? "'{$note}'" : 'NULL';

    $insert_query = "INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, change_note)
                     VALUES ($order_id, $previous_status_value, '$new_status', $changed_by, $note_value)";

    return mysqli_query($conn, $insert_query) ? true : false;
}

function provider_update_order_status($order_id, $provider_id, $order_action, $cancel_reason = '') {
    global $conn;

    $order_id = (int)$order_id;
    $provider_id = (int)$provider_id;
    $order_action = clean_input($order_action);
    $cancel_reason = clean_input($cancel_reason);

    $order_check = "SELECT id, status FROM orders WHERE id = $order_id AND provider_id = $provider_id LIMIT 1";
    $order_result = mysqli_query($conn, $order_check);
    $order = $order_result ? mysqli_fetch_assoc($order_result) : null;

    if(!$order) {
        return array('success' => false, 'message' => 'Order not found or not authorized.');
    }

    $current_status = $order['status'];
    $new_status = null;
    $update_query = '';
    $history_note = '';

    if($order_action === 'accept' && $current_status === 'pending') {
        $new_status = 'confirmed';
        $update_query = "UPDATE orders SET status = 'confirmed' WHERE id = $order_id";
        $history_note = 'Order accepted by provider';
    } elseif($order_action === 'reject' && $current_status === 'pending') {
        $new_status = 'cancelled';
        $update_query = "UPDATE orders SET status = 'cancelled', cancelled_by = $provider_id, cancellation_reason = 'Rejected by provider' WHERE id = $order_id";
        $history_note = 'Order rejected by provider';
    } elseif($order_action === 'in_progress' && $current_status === 'confirmed') {
        $new_status = 'in_progress';
        $update_query = "UPDATE orders SET status = 'in_progress' WHERE id = $order_id";
        $history_note = 'Work started on the order';
    } elseif($order_action === 'complete' && $current_status === 'in_progress') {
        $new_status = 'completed';
        $update_query = "UPDATE orders SET status = 'completed', completed_at = NOW() WHERE id = $order_id";
        $history_note = 'Order marked as completed';
    } elseif($order_action === 'cancel') {
        if($cancel_reason === '') {
            return array('success' => false, 'message' => 'Cancellation reason is required.');
        }

        $new_status = 'cancelled';
        $update_query = "UPDATE orders SET status = 'cancelled', cancelled_by = $provider_id, cancellation_reason = '$cancel_reason' WHERE id = $order_id";
        $history_note = $cancel_reason;
    } else {
        return array('success' => false, 'message' => 'Invalid action for the current order status.');
    }

    mysqli_begin_transaction($conn);

    $update_result = mysqli_query($conn, $update_query);
    $history_result = false;

    if($update_result) {
        $history_result = record_order_status_change($order_id, $current_status, $new_status, $provider_id, $history_note);
    }

    if($update_result && $history_result) {
        mysqli_commit($conn);

        // Trigger email notification if the new status is confirmed or completed
        if ($new_status === 'confirmed' || $new_status === 'completed') {
            require_once __DIR__ . '/order_notifications.php';
            send_order_status_email($conn, $order_id, $new_status);
        }

        return array('success' => true, 'message' => ucfirst(str_replace('_', ' ', $new_status)) . ' status updated successfully.');
    }

    mysqli_rollback($conn);
    return array('success' => false, 'message' => 'Unable to update the order status.');
}