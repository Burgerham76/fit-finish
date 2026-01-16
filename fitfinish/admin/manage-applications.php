<?php
require_once '../includes/config.php';
requireAdmin();

$page_title = "Manage Vendor Applications";
include '../includes/header.php';

$message = '';

// Handle application review
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $application_id = (int)$_GET['id'];
    $admin_id = $_SESSION['user_id'];
    
    // Get application details
    $check_sql = "SELECT * FROM vendor_applications WHERE application_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("i", $application_id);
    $stmt->execute();
    $app_result = $stmt->get_result();
    
    if ($app_result->num_rows > 0) {
        $application = $app_result->fetch_assoc();
        
        $conn->begin_transaction();
        
        try {
            if ($action == 'approve') {
                // Update application status
                $update_sql = "UPDATE vendor_applications SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() WHERE application_id = ?";
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param("ii", $admin_id, $application_id);
                $stmt->execute();
                
                // Update user role to vendor
                $user_sql = "UPDATE users SET role = 'vendor' WHERE user_id = ?";
                $user_stmt = $conn->prepare($user_sql);
                $user_stmt->bind_param("i", $application['user_id']);
                $user_stmt->execute();
                
                $message = '<div class="alert alert-success">Application approved! User is now a vendor.</div>';
                
            } elseif ($action == 'reject') {
                // Update application status
                $update_sql = "UPDATE vendor_applications SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW() WHERE application_id = ?";
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param("ii", $admin_id, $application_id);
                $stmt->execute();
                
                $message = '<div class="alert alert-info">Application rejected.</div>';
            }
            
            $conn->commit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Get filter
$status_filter = $_GET['status'] ?? 'pending';

// Build query
$sql = "SELECT a.*, u.full_name as applicant_name, u.email, u.created_at as user_joined 
        FROM vendor_applications a 
        JOIN users u ON a.user_id = u.user_id";
        
if (!empty($status_filter) && $status_filter != 'all') {
    $sql .= " WHERE a.status = ?";
    $params = [$status_filter];
    $types = "s";
} else {
    $params = [];
    $types = "";
}

$sql .= " ORDER BY a.applied_at DESC";

// Execute query
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $applications = $stmt->get_result();
} else {
    $applications = $conn->query($sql);
}
?>

<div class="container">
    <h1>Manage Vendor Applications</h1>
    
    <?php echo $message; ?>
    
    <!-- Filter Tabs -->
    <div style="margin-bottom: 2rem;">
        <div style="display: flex; gap: 0.5rem; border-bottom: 1px solid #eee;">
            <a href="manage-applications.php?status=pending" 
               style="padding: 0.75rem 1.5rem; text-decoration: none; border-bottom: 3px solid <?php echo $status_filter == 'pending' ? '#3498db' : 'transparent'; ?>; color: <?php echo $status_filter == 'pending' ? '#3498db' : '#666'; ?>;">
               Pending (<?php 
               $pending_count = $conn->query("SELECT COUNT(*) as count FROM vendor_applications WHERE status = 'pending'")->fetch_assoc()['count'];
               echo $pending_count;
               ?>)
            </a>
            <a href="manage-applications.php?status=approved" 
               style="padding: 0.75rem 1.5rem; text-decoration: none; border-bottom: 3px solid <?php echo $status_filter == 'approved' ? '#3498db' : 'transparent'; ?>; color: <?php echo $status_filter == 'approved' ? '#3498db' : '#666'; ?>;">
               Approved
            </a>
            <a href="manage-applications.php?status=rejected" 
               style="padding: 0.75rem 1.5rem; text-decoration: none; border-bottom: 3px solid <?php echo $status_filter == 'rejected' ? '#3498db' : 'transparent'; ?>; color: <?php echo $status_filter == 'rejected' ? '#3498db' : '#666'; ?>;">
               Rejected
            </a>
            <a href="manage-applications.php?status=all" 
               style="padding: 0.75rem 1.5rem; text-decoration: none; border-bottom: 3px solid <?php echo $status_filter == 'all' ? '#3498db' : 'transparent'; ?>; color: <?php echo $status_filter == 'all' ? '#3498db' : '#666'; ?>;">
               All
            </a>
        </div>
    </div>
    
    <?php if ($applications->num_rows === 0): ?>
        <div style="text-align: center; padding: 4rem; background: white; border-radius: 8px;">
            <h3>No applications found</h3>
            <p>No <?php echo $status_filter; ?> applications at the moment.</p>
        </div>
    <?php else: ?>
        <div class="applications-list">
            <?php while ($app = $applications->fetch_assoc()): ?>
                <div style="background: white; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 1.5rem; overflow: hidden;">
                    <!-- Application Header -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; background: #f8f9fa; border-bottom: 1px solid #eee;">
                        <div>
                            <strong><?php echo $app['business_name']; ?></strong>
                            <span style="margin-left: 1rem; padding: 0.25rem 0.75rem; background: 
                                <?php echo $app['status'] == 'pending' ? '#fff3cd' : 
                                         ($app['status'] == 'approved' ? '#d4edda' : '#f8d7da'); ?>; 
                                color: <?php echo $app['status'] == 'pending' ? '#856404' : 
                                               ($app['status'] == 'approved' ? '#155724' : '#721c24'); ?>; 
                                border-radius: 4px; font-size: 0.9rem;">
                                <?php echo ucfirst($app['status']); ?>
                            </span>
                        </div>
                        <div>
                            <span style="color: #666; font-size: 0.9rem;">
                                Applied: <?php echo date('M j, Y', strtotime($app['applied_at'])); ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Application Details -->
                    <div style="padding: 1.5rem;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                            <div>
                                <h4>Applicant Information</h4>
                                <p><strong>Name:</strong> <?php echo $app['applicant_name']; ?></p>
                                <p><strong>Email:</strong> <?php echo $app['email']; ?></p>
                                <p><strong>Joined:</strong> <?php echo date('M j, Y', strtotime($app['user_joined'])); ?></p>
                            </div>
                            
                            <div>
                                <h4>Business Information</h4>
                                <p><strong>Business Name:</strong> <?php echo $app['business_name']; ?></p>
                                <p><strong>Contact Email:</strong> <?php echo $app['contact_email']; ?></p>
                                <p><strong>Contact Phone:</strong> <?php echo $app['contact_phone'] ?? 'Not provided'; ?></p>
                            </div>
                        </div>
                        
                        <!-- Business Description -->
                        <div style="margin-bottom: 1.5rem;">
                            <h4>Business Description</h4>
                            <div style="background: #f8f9fa; padding: 1rem; border-radius: 4px; margin-top: 0.5rem;">
                                <?php echo nl2br(htmlspecialchars($app['business_description'])); ?>
                            </div>
                        </div>
                        
                        <!-- Review Info -->
                        <?php if ($app['status'] != 'pending' && $app['reviewed_by']): 
                            $reviewer_sql = "SELECT full_name FROM users WHERE user_id = ?";
                            $reviewer_stmt = $conn->prepare($reviewer_sql);
                            $reviewer_stmt->bind_param("i", $app['reviewed_by']);
                            $reviewer_stmt->execute();
                            $reviewer_result = $reviewer_stmt->get_result();
                            $reviewer = $reviewer_result->fetch_assoc();
                        ?>
                            <div style="background: #e8f4ff; padding: 1rem; border-radius: 4px; margin-bottom: 1rem;">
                                <p><strong>Reviewed by:</strong> <?php echo $reviewer['full_name']; ?></p>
                                <p><strong>Reviewed on:</strong> <?php echo date('M j, Y, g:i a', strtotime($app['reviewed_at'])); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Actions -->
                        <?php if ($app['status'] == 'pending'): ?>
                            <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                                <a href="manage-applications.php?action=approve&id=<?php echo $app['application_id']; ?>" 
                                   class="btn btn-success"
                                   onclick="return confirm('Approve this vendor application?')">
                                    <i class="fas fa-check"></i> Approve
                                </a>
                                <a href="manage-applications.php?action=reject&id=<?php echo $app['application_id']; ?>" 
                                   class="btn btn-danger"
                                   onclick="return confirm('Reject this vendor application?')">
                                    <i class="fas fa-times"></i> Reject
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>