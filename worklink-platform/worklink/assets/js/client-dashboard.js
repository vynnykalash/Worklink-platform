// WorkLink Platform - Client Dashboard JavaScript

// Global variables
let currentSection = 'overview';
let currentConversation = null;
let categories = [];
let userProfile = null;

// Initialize dashboard
document.addEventListener('DOMContentLoaded', function() {
    initializeDashboard();
    setupEventListeners();
    loadInitialData();
});

// Initialize Dashboard
function initializeDashboard() {
    // Check authentication
    const token = localStorage.getItem('worklink_token');
    if (!token) {
        window.location.href = 'index.html';
        return;
    }
    
    // Setup navigation
    setupSidebarNavigation();
    
    // Load user profile
    loadUserProfile();
    
    console.log('Client dashboard initialized');
}

// Setup Event Listeners
function setupEventListeners() {
    // Sidebar navigation
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const section = this.dataset.section;
            if (section) {
                switchSection(section);
            }
        });
    });
    
    // Post job form
    const postJobForm = document.getElementById('postJobForm');
    if (postJobForm) {
        postJobForm.addEventListener('submit', handlePostJob);
    }
    
    // Profile form
    const profileForm = document.getElementById('profileForm');
    if (profileForm) {
        profileForm.addEventListener('submit', handleUpdateProfile);
    }
    
    // Message form
    const messageForm = document.getElementById('messageForm');
    if (messageForm) {
        messageForm.addEventListener('submit', handleSendMessage);
    }
    
    // Job filters
    const filterBtns = document.querySelectorAll('.filter-btn');
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const status = this.dataset.status;
            filterJobs(status);
            
            // Update active filter
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Search workers
    const workerSearch = document.getElementById('workerSearch');
    if (workerSearch) {
        workerSearch.addEventListener('input', debounce(searchWorkers, 500));
    }
    
    // Filter controls
    const filterControls = document.querySelectorAll('.filter-controls select');
    filterControls.forEach(control => {
        control.addEventListener('change', searchWorkers);
    });
}

// Setup Sidebar Navigation
function setupSidebarNavigation() {
    const navItems = document.querySelectorAll('.nav-item');
    
    navItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all items
            navItems.forEach(nav => nav.classList.remove('active'));
            
            // Add active class to clicked item
            this.classList.add('active');
            
            // Get section from data attribute
            const section = this.dataset.section;
            if (section) {
                switchSection(section);
            }
        });
    });
}

// Switch Dashboard Section
function switchSection(sectionName) {
    // Hide all sections
    const sections = document.querySelectorAll('.dashboard-section');
    sections.forEach(section => section.classList.remove('active'));
    
    // Show target section
    const targetSection = document.getElementById(`${sectionName}-section`);
    if (targetSection) {
        targetSection.classList.add('active');
        currentSection = sectionName;
        
        // Load section-specific data
        loadSectionData(sectionName);
    }
}

// Load Section Data
function loadSectionData(section) {
    switch (section) {
        case 'overview':
            loadOverviewData();
            break;
        case 'post-job':
            loadCategories();
            break;
        case 'my-jobs':
            loadMyJobs();
            break;
        case 'find-workers':
            loadWorkers();
            loadCategories();
            break;
        case 'messages':
            loadConversations();
            break;
        case 'wallet':
            loadWalletData();
            break;
        case 'profile':
            loadProfileData();
            break;
    }
}

// Load Initial Data
function loadInitialData() {
    loadOverviewData();
    loadCategories();
    loadUnreadMessageCount();
}

// Load User Profile
async function loadUserProfile() {
    try {
        const response = await makeAPIRequest('/backend/api/auth/profile');
        
        if (response.user) {
            userProfile = response.user;
            updateUserInfo(response.user);
        }
    } catch (error) {
        console.error('Failed to load user profile:', error);
    }
}

// Update User Info in Navigation
function updateUserInfo(user) {
    const userName = document.getElementById('userName');
    const userAvatar = document.getElementById('userAvatar');
    
    if (userName) {
        userName.textContent = `${user.first_name} ${user.last_name}`;
    }
    
    if (userAvatar && user.profile_photo) {
        userAvatar.src = user.profile_photo;
    }
}

// Load Overview Data
async function loadOverviewData() {
    try {
        // Load job statistics
        const jobsResponse = await makeAPIRequest('/backend/api/jobs?my-jobs=true&limit=100');
        const jobs = jobsResponse.jobs || [];
        
        // Calculate stats
        const totalJobs = jobs.length;
        const activeJobs = jobs.filter(job => job.status === 'in_progress').length;
        const completedJobs = jobs.filter(job => job.status === 'completed').length;
        
        // Update stats
        document.getElementById('totalJobs').textContent = totalJobs;
        document.getElementById('activeJobs').textContent = activeJobs;
        document.getElementById('completedJobs').textContent = completedJobs;
        
        // Load recent jobs
        const recentJobs = jobs.slice(0, 5);
        displayRecentJobs(recentJobs);
        
        // Load recent messages
        loadRecentMessages();
        
    } catch (error) {
        console.error('Failed to load overview data:', error);
    }
}

// Display Recent Jobs
function displayRecentJobs(jobs) {
    const container = document.getElementById('recentJobs');
    if (!container) return;
    
    if (jobs.length === 0) {
        container.innerHTML = '<p class="empty-state">No jobs posted yet.</p>';
        return;
    }
    
    container.innerHTML = jobs.map(job => `
        <div class="job-item">
            <div class="job-item-header">
                <h4>${job.title}</h4>
                <span class="job-status ${job.status}">${job.status.replace('_', ' ')}</span>
            </div>
            <p class="job-item-meta">
                <i class="fas fa-calendar"></i>
                ${formatDate(job.created_at)}
                ${job.application_count ? `• ${job.application_count} applications` : ''}
            </p>
        </div>
    `).join('');
}

// Load Recent Messages
async function loadRecentMessages() {
    try {
        const response = await makeAPIRequest('/backend/api/messages?conversations=true');
        const conversations = response.conversations || [];
        
        const recentConversations = conversations.slice(0, 5);
        displayRecentMessages(recentConversations);
        
    } catch (error) {
        console.error('Failed to load recent messages:', error);
    }
}

// Display Recent Messages
function displayRecentMessages(conversations) {
    const container = document.getElementById('recentMessages');
    if (!container) return;
    
    if (conversations.length === 0) {
        container.innerHTML = '<p class="empty-state">No messages yet.</p>';
        return;
    }
    
    container.innerHTML = conversations.map(conv => `
        <div class="message-item">
            <div class="message-item-header">
                <img src="${conv.other_user_photo || '../assets/images/default-avatar.jpg'}" alt="${conv.other_user_name}" class="message-avatar">
                <div class="message-info">
                    <h4>${conv.other_user_name}</h4>
                    <p>${conv.last_message || 'No messages yet'}</p>
                </div>
            </div>
            <span class="message-time">${formatTime(conv.last_message_time)}</span>
        </div>
    `).join('');
}

// Load Categories
async function loadCategories() {
    try {
        const response = await makeAPIRequest('/backend/api/categories');
        categories = response.categories || [];
        
        // Populate category selects
        const categorySelects = document.querySelectorAll('#jobCategory, #categoryFilter');
        categorySelects.forEach(select => {
            if (select.id === 'jobCategory') {
                select.innerHTML = '<option value="">Select a category</option>' +
                    categories.map(cat => `<option value="${cat.id}">${cat.name}</option>`).join('');
            } else {
                select.innerHTML = '<option value="">All Categories</option>' +
                    categories.map(cat => `<option value="${cat.id}">${cat.name}</option>`).join('');
            }
        });
        
    } catch (error) {
        console.error('Failed to load categories:', error);
        // Use fallback categories
        const fallbackCategories = [
            { id: 1, name: 'Carpentry' },
            { id: 2, name: 'Plumbing' },
            { id: 3, name: 'Electrical' },
            { id: 4, name: 'Masonry' },
            { id: 5, name: 'Tailoring' },
            { id: 6, name: 'Hair & Beauty' }
        ];
        
        const categorySelects = document.querySelectorAll('#jobCategory, #categoryFilter');
        categorySelects.forEach(select => {
            if (select.id === 'jobCategory') {
                select.innerHTML = '<option value="">Select a category</option>' +
                    fallbackCategories.map(cat => `<option value="${cat.id}">${cat.name}</option>`).join('');
            } else {
                select.innerHTML = '<option value="">All Categories</option>' +
                    fallbackCategories.map(cat => `<option value="${cat.id}">${cat.name}</option>`).join('');
            }
        });
    }
}

// Handle Post Job
async function handlePostJob(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const formData = new FormData(form);
    
    // Validate form
    if (!validateJobForm(form)) {
        return;
    }
    
    showLoading(submitBtn);
    
    const jobData = {
        title: formData.get('title'),
        category_id: parseInt(formData.get('category_id')),
        description: formData.get('description'),
        budget_min: parseFloat(formData.get('budget_min')) || 0,
        budget_max: parseFloat(formData.get('budget_max')) || 0,
        location: formData.get('location'),
        deadline: formData.get('deadline') || null
    };
    
    try {
        const response = await makeAPIRequest('/backend/api/jobs', {
            method: 'POST',
            body: JSON.stringify(jobData)
        });
        
        if (response.job_id) {
            showNotification('Job posted successfully!', 'success');
            form.reset();
            
            // Switch to my jobs section
            setTimeout(() => {
                switchSection('my-jobs');
                document.querySelector('[data-section="my-jobs"]').click();
            }, 1000);
        } else {
            showNotification(response.error || 'Failed to post job', 'error');
        }
        
    } catch (error) {
        console.error('Failed to post job:', error);
        showNotification('Failed to post job. Please try again.', 'error');
    } finally {
        hideLoading(submitBtn);
    }
}

// Validate Job Form
function validateJobForm(form) {
    const title = form.querySelector('#jobTitle').value.trim();
    const category = form.querySelector('#jobCategory').value;
    const description = form.querySelector('#jobDescription').value.trim();
    
    if (!title) {
        showNotification('Job title is required', 'error');
        return false;
    }
    
    if (!category) {
        showNotification('Please select a category', 'error');
        return false;
    }
    
    if (!description || description.length < 20) {
        showNotification('Job description must be at least 20 characters', 'error');
        return false;
    }
    
    const budgetMin = parseFloat(form.querySelector('#budgetMin').value) || 0;
    const budgetMax = parseFloat(form.querySelector('#budgetMax').value) || 0;
    
    if (budgetMax > 0 && budgetMin > budgetMax) {
        showNotification('Minimum budget cannot be greater than maximum budget', 'error');
        return false;
    }
    
    return true;
}

// Load My Jobs
async function loadMyJobs(status = 'all') {
    const container = document.getElementById('myJobsList');
    if (!container) return;
    
    container.innerHTML = '<div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> Loading jobs...</div>';
    
    try {
        let url = '/backend/api/jobs?my-jobs=true&limit=50';
        if (status !== 'all') {
            url += `&status=${status}`;
        }
        
        const response = await makeAPIRequest(url);
        const jobs = response.jobs || [];
        
        displayMyJobs(jobs);
        
    } catch (error) {
        console.error('Failed to load jobs:', error);
        container.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><h3>Failed to load jobs</h3><p>Please try again later.</p></div>';
    }
}

// Display My Jobs
function displayMyJobs(jobs) {
    const container = document.getElementById('myJobsList');
    if (!container) return;
    
    if (jobs.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-briefcase"></i>
                <h3>No jobs found</h3>
                <p>You haven't posted any jobs yet. <a href="#post-job" onclick="switchSection('post-job')">Post your first job</a></p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = jobs.map(job => `
        <div class="job-card">
            <div class="job-header">
                <div>
                    <h3 class="job-title">${job.title}</h3>
                    <p class="job-category">${job.category_name}</p>
                </div>
                <span class="job-status ${job.status}">${job.status.replace('_', ' ')}</span>
            </div>
            
            <p class="job-description">${job.description}</p>
            
            <div class="job-meta">
                <span><i class="fas fa-map-marker-alt"></i> ${job.location || 'Remote'}</span>
                <span><i class="fas fa-calendar"></i> ${formatDate(job.created_at)}</span>
                ${job.deadline ? `<span><i class="fas fa-clock"></i> Due ${formatDate(job.deadline)}</span>` : ''}
            </div>
            
            <div class="job-budget">
                ${job.budget_min && job.budget_max ? 
                    `$${job.budget_min} - $${job.budget_max}` : 
                    job.budget_max ? `Up to $${job.budget_max}` : 'Budget negotiable'
                }
            </div>
            
            <div class="job-actions">
                <button class="btn btn-outline btn-small" onclick="viewJobApplications(${job.id})">
                    <i class="fas fa-users"></i>
                    ${job.application_count || 0} Applications
                </button>
                <button class="btn btn-primary btn-small" onclick="editJob(${job.id})">
                    <i class="fas fa-edit"></i>
                    Edit
                </button>
            </div>
        </div>
    `).join('');
}

// Filter Jobs
function filterJobs(status) {
    loadMyJobs(status);
}

// Load Workers
async function loadWorkers() {
    const container = document.getElementById('workersList');
    if (!container) return;
    
    container.innerHTML = '<div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> Loading workers...</div>';
    
    try {
        const response = await makeAPIRequest('/backend/api/workers?limit=20');
        const workers = response.workers || [];
        
        displayWorkers(workers);
        
    } catch (error) {
        console.error('Failed to load workers:', error);
        container.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><h3>Failed to load workers</h3><p>Please try again later.</p></div>';
    }
}

// Display Workers
function displayWorkers(workers) {
    const container = document.getElementById('workersList');
    if (!container) return;
    
    if (workers.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <h3>No workers found</h3>
                <p>Try adjusting your search filters.</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = workers.map(worker => `
        <div class="worker-card">
            <div class="worker-header">
                <img src="${worker.profile_photo || '../assets/images/default-avatar.jpg'}" alt="${worker.first_name} ${worker.last_name}" class="worker-avatar">
                <h3 class="worker-name">${worker.first_name} ${worker.last_name}</h3>
                <p class="worker-skill">${worker.skills ? worker.skills.split(',')[0] : 'Skilled Worker'}</p>
                <div class="worker-rating">
                    <div class="stars">
                        ${generateStars(worker.rating || 0)}
                    </div>
                    <span>${worker.rating || 0} (${worker.total_jobs || 0} jobs)</span>
                </div>
                <p class="worker-rate">$${worker.hourly_rate || 0}/hour</p>
            </div>
            
            <div class="worker-body">
                ${worker.skills ? `
                    <div class="worker-skills">
                        <h4>Skills</h4>
                        <div class="skills-list">
                            ${worker.skills.split(',').slice(0, 3).map(skill => 
                                `<span class="skill-tag">${skill.trim()}</span>`
                            ).join('')}
                        </div>
                    </div>
                ` : ''}
                
                <div class="worker-actions">
                    <button class="btn btn-outline btn-small" onclick="viewWorkerProfile(${worker.id})">
                        <i class="fas fa-user"></i>
                        View Profile
                    </button>
                    <button class="btn btn-primary btn-small" onclick="contactWorker(${worker.id})">
                        <i class="fas fa-message"></i>
                        Contact
                    </button>
                </div>
            </div>
        </div>
    `).join('');
}

// Generate Stars HTML
function generateStars(rating) {
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 >= 0.5;
    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    
    let starsHTML = '';
    
    // Full stars
    for (let i = 0; i < fullStars; i++) {
        starsHTML += '<i class="fas fa-star"></i>';
    }
    
    // Half star
    if (hasHalfStar) {
        starsHTML += '<i class="fas fa-star-half-alt"></i>';
    }
    
    // Empty stars
    for (let i = 0; i < emptyStars; i++) {
        starsHTML += '<i class="far fa-star"></i>';
    }
    
    return starsHTML;
}

// Search Workers
async function searchWorkers() {
    const searchTerm = document.getElementById('workerSearch').value.trim();
    const category = document.getElementById('categoryFilter').value;
    const location = document.getElementById('locationFilter').value;
    const rating = document.getElementById('ratingFilter').value;
    
    const container = document.getElementById('workersList');
    if (!container) return;
    
    container.innerHTML = '<div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> Searching...</div>';
    
    try {
        let url = '/backend/api/workers?limit=20';
        
        if (searchTerm) url += `&search=${encodeURIComponent(searchTerm)}`;
        if (category) url += `&category=${category}`;
        if (location) url += `&location=${encodeURIComponent(location)}`;
        if (rating) url += `&rating=${rating}`;
        
        const response = await makeAPIRequest(url);
        const workers = response.workers || [];
        
        displayWorkers(workers);
        
    } catch (error) {
        console.error('Failed to search workers:', error);
        container.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><h3>Search failed</h3><p>Please try again later.</p></div>';
    }
}

// Load Conversations
async function loadConversations() {
    try {
        const response = await makeAPIRequest('/backend/api/messages?conversations=true');
        const conversations = response.conversations || [];
        
        displayConversations(conversations);
        
    } catch (error) {
        console.error('Failed to load conversations:', error);
    }
}

// Display Conversations
function displayConversations(conversations) {
    const container = document.getElementById('conversationsList');
    if (!container) return;
    
    if (conversations.length === 0) {
        container.innerHTML = '<div class="empty-state"><p>No conversations yet</p></div>';
        return;
    }
    
    container.innerHTML = conversations.map(conv => `
        <div class="conversation-item" onclick="openConversation(${conv.other_user_id}, '${conv.other_user_name}', '${conv.other_user_photo || '../assets/images/default-avatar.jpg'}')">
            <div class="conversation-header">
                <img src="${conv.other_user_photo || '../assets/images/default-avatar.jpg'}" alt="${conv.other_user_name}" class="conversation-avatar">
                <div>
                    <div class="conversation-name">${conv.other_user_name}</div>
                    ${conv.unread_count > 0 ? `<span class="badge">${conv.unread_count}</span>` : ''}
                </div>
            </div>
            <div class="conversation-preview">${conv.last_message || 'No messages yet'}</div>
        </div>
    `).join('');
}

// Open Conversation
async function openConversation(userId, userName, userPhoto) {
    currentConversation = { userId, userName, userPhoto };
    
    // Update chat header
    const chatHeader = document.getElementById('chatHeader');
    const chatUserName = document.getElementById('chatUserName');
    const chatAvatar = chatHeader.querySelector('.chat-avatar');
    
    chatHeader.style.display = 'flex';
    chatUserName.textContent = userName;
    chatAvatar.src = userPhoto;
    
    // Show chat input
    document.getElementById('chatInput').style.display = 'block';
    
    // Load messages
    await loadConversationMessages(userId);
    
    // Mark as read
    await markConversationAsRead(userId);
}

// Load Conversation Messages
async function loadConversationMessages(userId) {
    const container = document.getElementById('chatMessages');
    if (!container) return;
    
    try {
        const response = await makeAPIRequest(`/backend/api/messages?conversation=true&user_id=${userId}&limit=50`);
        const messages = response.messages || [];
        
        displayMessages(messages);
        
        // Scroll to bottom
        container.scrollTop = container.scrollHeight;
        
    } catch (error) {
        console.error('Failed to load messages:', error);
    }
}

// Display Messages
function displayMessages(messages) {
    const container = document.getElementById('chatMessages');
    if (!container) return;
    
    if (messages.length === 0) {
        container.innerHTML = '<div class="no-conversation"><p>No messages yet. Start the conversation!</p></div>';
        return;
    }
    
    container.innerHTML = messages.map(msg => `
        <div class="message ${msg.sender_id === userProfile.id ? 'sent' : 'received'}">
            <img src="${msg.sender_photo || '../assets/images/default-avatar.jpg'}" alt="Avatar" class="message-avatar">
            <div class="message-content">
                ${msg.message}
                <div class="message-time">${formatTime(msg.sent_at)}</div>
            </div>
        </div>
    `).join('');
}

// Handle Send Message
async function handleSendMessage(e) {
    e.preventDefault();
    
    if (!currentConversation) return;
    
    const form = e.target;
    const messageInput = form.querySelector('#messageText');
    const message = messageInput.value.trim();
    
    if (!message) return;
    
    try {
        const response = await makeAPIRequest('/backend/api/messages?send=true', {
            method: 'POST',
            body: JSON.stringify({
                receiver_id: currentConversation.userId,
                message: message
            })
        });
        
        if (response.message_id) {
            messageInput.value = '';
            
            // Reload messages
            await loadConversationMessages(currentConversation.userId);
        }
        
    } catch (error) {
        console.error('Failed to send message:', error);
        showNotification('Failed to send message', 'error');
    }
}

// Mark Conversation as Read
async function markConversationAsRead(userId) {
    try {
        await makeAPIRequest('/backend/api/messages?mark-read=true', {
            method: 'POST',
            body: JSON.stringify({
                sender_id: userId
            })
        });
        
        // Update unread count
        loadUnreadMessageCount();
        
    } catch (error) {
        console.error('Failed to mark as read:', error);
    }
}

// Load Unread Message Count
async function loadUnreadMessageCount() {
    try {
        const response = await makeAPIRequest('/backend/api/messages?unread-count=true');
        const count = response.unread_count || 0;
        
        const badge = document.getElementById('messagesBadge');
        if (badge) {
            badge.textContent = count;
            badge.style.display = count > 0 ? 'block' : 'none';
        }
        
    } catch (error) {
        console.error('Failed to load unread count:', error);
    }
}

// Load Wallet Data
async function loadWalletData() {
    try {
        const response = await makeAPIRequest('/backend/api/wallet');
        const wallet = response.wallet || {};
        
        // Update balance
        const balanceElement = document.getElementById('walletBalance');
        if (balanceElement) {
            balanceElement.textContent = formatCurrency(wallet.balance || 0);
        }
        
        // Load transactions
        loadTransactions();
        
    } catch (error) {
        console.error('Failed to load wallet data:', error);
    }
}

// Load Transactions
async function loadTransactions() {
    try {
        const response = await makeAPIRequest('/backend/api/wallet/transactions?limit=20');
        const transactions = response.transactions || [];
        
        displayTransactions(transactions);
        
    } catch (error) {
        console.error('Failed to load transactions:', error);
    }
}

// Display Transactions
function displayTransactions(transactions) {
    const container = document.getElementById('transactionsList');
    if (!container) return;
    
    if (transactions.length === 0) {
        container.innerHTML = '<div class="empty-state"><p>No transactions yet</p></div>';
        return;
    }
    
    container.innerHTML = transactions.map(transaction => `
        <div class="transaction-item">
            <div class="transaction-info">
                <div class="transaction-icon ${transaction.transaction_type}">
                    <i class="fas fa-${getTransactionIcon(transaction.transaction_type)}"></i>
                </div>
                <div class="transaction-details">
                    <h4>${getTransactionTitle(transaction.transaction_type)}</h4>
                    <p>${transaction.description || formatDate(transaction.created_at)}</p>
                </div>
            </div>
            <div class="transaction-amount ${transaction.transaction_type === 'deposit' ? 'positive' : 'negative'}">
                ${transaction.transaction_type === 'deposit' ? '+' : '-'}${formatCurrency(transaction.amount)}
            </div>
        </div>
    `).join('');
}

// Get Transaction Icon
function getTransactionIcon(type) {
    const icons = {
        deposit: 'plus',
        payment: 'minus',
        withdrawal: 'arrow-up',
        earning: 'dollar-sign'
    };
    return icons[type] || 'exchange-alt';
}

// Get Transaction Title
function getTransactionTitle(type) {
    const titles = {
        deposit: 'Deposit',
        payment: 'Payment',
        withdrawal: 'Withdrawal',
        earning: 'Earning'
    };
    return titles[type] || 'Transaction';
}

// Load Profile Data
function loadProfileData() {
    if (!userProfile) return;
    
    // Populate form fields
    const fields = {
        'profileFirstName': userProfile.first_name,
        'profileLastName': userProfile.last_name,
        'profileEmail': userProfile.email,
        'profilePhone': userProfile.phone,
        'profileLocation': userProfile.location,
        'profileBio': userProfile.bio
    };
    
    Object.entries(fields).forEach(([fieldId, value]) => {
        const field = document.getElementById(fieldId);
        if (field && value) {
            field.value = value;
        }
    });
    
    // Update profile avatar
    const profileAvatar = document.getElementById('profileAvatar');
    if (profileAvatar && userProfile.profile_photo) {
        profileAvatar.src = userProfile.profile_photo;
    }
}

// Handle Update Profile
async function handleUpdateProfile(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const formData = new FormData(form);
    
    showLoading(submitBtn);
    
    const profileData = {
        first_name: formData.get('first_name'),
        last_name: formData.get('last_name'),
        phone: formData.get('phone'),
        location: formData.get('location'),
        bio: formData.get('bio')
    };
    
    try {
        const response = await makeAPIRequest('/backend/api/auth/profile', {
            method: 'PUT',
            body: JSON.stringify(profileData)
        });
        
        if (response.message) {
            showNotification('Profile updated successfully!', 'success');
            
            // Reload user profile
            await loadUserProfile();
        } else {
            showNotification(response.error || 'Failed to update profile', 'error');
        }
        
    } catch (error) {
        console.error('Failed to update profile:', error);
        showNotification('Failed to update profile. Please try again.', 'error');
    } finally {
        hideLoading(submitBtn);
    }
}

// Utility Functions
function viewJobApplications(jobId) {
    // TODO: Implement job applications modal
    showNotification('Job applications view coming soon!', 'info');
}

function editJob(jobId) {
    // TODO: Implement job editing
    showNotification('Job editing coming soon!', 'info');
}

function viewWorkerProfile(workerId) {
    // TODO: Implement worker profile modal
    showNotification('Worker profile view coming soon!', 'info');
}

function contactWorker(workerId) {
    // TODO: Implement direct messaging
    showNotification('Direct messaging coming soon!', 'info');
}

function showAddFundsModal() {
    showNotification('Add funds feature coming soon!', 'info');
}

function showWithdrawModal() {
    showNotification('Withdraw feature coming soon!', 'info');
}

function uploadAvatar() {
    showNotification('Avatar upload coming soon!', 'info');
}

function refreshConversations() {
    loadConversations();
    showNotification('Conversations refreshed', 'success');
}

// Auto-refresh messages every 30 seconds
setInterval(() => {
    if (currentSection === 'messages' && currentConversation) {
        loadConversationMessages(currentConversation.userId);
    }
    loadUnreadMessageCount();
}, 30000);

