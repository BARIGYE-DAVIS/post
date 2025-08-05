// Complete Dashboard JavaScript - BARIGYE-DAVIS | 2025-08-05 13:25:25
let currentGeneratedContent = null;
let isGenerating = false;

// DOM Elements
const articleInput = document.getElementById('articleInput');
const submitBtn = document.getElementById('submitBtn');
const loader = document.getElementById('loader');
const errorDiv = document.getElementById('error');
const resultsDiv = document.getElementById('results');
const regenerateBtn = document.getElementById('regenerateBtn');

const linkedinHeadline = document.getElementById('linkedinHeadline');
const linkedinPost = document.getElementById('linkedinPost');
const xPost = document.getElementById('xPost');
const facebookPost = document.getElementById('facebookPost');

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    console.log('Complete n8n Webhook HTTP Request AI Content Generator - BARIGYE-DAVIS - 2025-08-05 13:25:25');
    console.log('Display elements found:', {
        linkedinHeadline: !!linkedinHeadline,
        linkedinPost: !!linkedinPost,
        xPost: !!xPost,
        facebookPost: !!facebookPost,
        resultsDiv: !!resultsDiv,
        loader: !!loader,
        errorDiv: !!errorDiv
    });
    
    initializeEventListeners();
    initializeSidebar();
    showSection('generator');
    
    // Hide save button (auto-save only)
    const saveBtn = document.getElementById('saveBtn');
    if (saveBtn) saveBtn.style.display = 'none';
});

function initializeEventListeners() {
    if (submitBtn) submitBtn.addEventListener('click', generateContent);
    if (regenerateBtn) regenerateBtn.addEventListener('click', regenerateContent);
    
    if (articleInput) {
        articleInput.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'Enter') {
                e.preventDefault();
                generateContent();
            }
        });
        articleInput.addEventListener('input', autoResizeTextarea);
    }
    
    // Copy buttons
    document.addEventListener('click', function(e) {
        if (e.target.closest('.copy-btn')) {
            const platform = e.target.closest('.copy-btn').getAttribute('data-platform');
            if (platform) copyToClipboard(platform);
        }
    });
    
    console.log('Event listeners initialized - 2025-08-05 13:25:25');
}

async function generateContent() {
    const content = articleInput.value.trim();
    
    if (!content) {
        showError('Please enter some content to generate posts.');
        return;
    }
    
    if (content.length < 10) {
        showError('Content must be at least 10 characters long.');
        return;
    }
    
    if (isGenerating) return;
    
    isGenerating = true;
    showLoader();
    hideError();
    hideResults();
    
    console.log('Starting n8n webhook HTTP request content generation at 2025-08-05 13:25:25...');
    
    try {
        // Prepare request data
        const requestData = {
            content: content,
            timestamp: '2025-08-05 13:25:25',
            user_login: 'BARIGYE-DAVIS'
        };
        
        const response = await fetch('api/generate.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-User-Login': 'BARIGYE-DAVIS',
                'X-Timestamp': '2025-08-05 13:25:25'
            },
            body: JSON.stringify(requestData)
        });
        
        const responseText = await response.text();
        console.log('Raw API response received at 2025-08-05 13:25:25:', responseText.substring(0, 300) + '...');
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('JSON parse error at 2025-08-05 13:25:25:', parseError);
            throw new Error('Server returned invalid response: ' + responseText.substring(0, 100));
        }
        
        console.log('Parsed API response at 2025-08-05 13:25:25:', data);
        
        if (data.success) {
            console.log('✅ n8n webhook generation successful! Data received at 2025-08-05 13:25:25:', data.data);
            
            currentGeneratedContent = data.data;
            
            // Display the content immediately
            displayGeneratedContent(data.data);
            showResults();
            
            let successMessage = `✅ Generated via ${data.source} (${data.processing_time}ms)`;
            if (data.auto_saved) {
                successMessage += ` | Auto-saved (ID: ${data.post_id})`;
            } else {
                successMessage += ` | Save failed: ${data.save_message}`;
            }
            
            showToast(successMessage, 'success');
            
            console.log('✅ n8n webhook generation completed successfully at 2025-08-05 13:25:25:', {
                user_id: data.user_id,
                post_id: data.post_id,
                auto_saved: data.auto_saved,
                source: data.source,
                timestamp: data.timestamp,
                content_lengths: {
                    linkedin_headline: data.data.linkedin_headline?.length || 0,
                    linkedin_post: data.data.linkedin_post?.length || 0,
                    x_post: data.data.x_post?.length || 0,
                    facebook_post: data.data.facebook_post?.length || 0
                }
            });
            
        } else {
            console.error('❌ n8n webhook generation failed at 2025-08-05 13:25:25:', data.error);
            
            // Show detailed error information for debugging
            let errorMessage = `Generation failed: ${data.error}`;
            if (data.raw_response) {
                console.log('Raw webhook response for debugging:', data.raw_response.substring(0, 500));
            }
            if (data.parsed_data) {
                console.log('Parsed webhook data for debugging:', data.parsed_data);
            }
            if (data.debug_info) {
                console.log('Debug info for debugging:', data.debug_info);
            }
            
            throw new Error(errorMessage);
        }
        
    } catch (error) {
        console.error('❌ Error in generateContent at 2025-08-05 13:25:25:', error);
        showError(`Generation failed: ${error.message}`);
        showToast('Content generation failed', 'error');
    } finally {
        isGenerating = false;
        hideLoader();
    }
}

function displayGeneratedContent(data) {
    console.log('Displaying n8n webhook generated content at 2025-08-05 13:25:25:', data);
    
    // LinkedIn Headline
    if (linkedinHeadline) {
        const headline = data.linkedin_headline || '';
        linkedinHeadline.textContent = headline;
        console.log('✅ LinkedIn headline displayed at 2025-08-05 13:25:25:', headline.substring(0, 50) + (headline.length > 50 ? '...' : ''));
    } else {
        console.error('❌ LinkedIn headline element not found at 2025-08-05 13:25:25!');
    }
    
    // LinkedIn Post
    if (linkedinPost) {
        const post = data.linkedin_post || '';
        linkedinPost.textContent = post;
        console.log('✅ LinkedIn post displayed at 2025-08-05 13:25:25:', post.substring(0, 50) + (post.length > 50 ? '...' : ''));
    } else {
        console.error('❌ LinkedIn post element not found at 2025-08-05 13:25:25!');
    }
    
    // X/Twitter Post
    if (xPost) {
        const tweet = data.x_post || '';
        xPost.textContent = tweet;
        console.log('✅ X/Twitter post displayed at 2025-08-05 13:25:25:', tweet.substring(0, 50) + (tweet.length > 50 ? '...' : ''));
    } else {
        console.error('❌ X/Twitter post element not found at 2025-08-05 13:25:25!');
    }
    
    // Facebook Post
    if (facebookPost) {
        const fbPost = data.facebook_post || '';
        facebookPost.textContent = fbPost;
        console.log('✅ Facebook post displayed at 2025-08-05 13:25:25:', fbPost.substring(0, 50) + (fbPost.length > 50 ? '...' : ''));
    } else {
        console.error('❌ Facebook post element not found at 2025-08-05 13:25:25!');
    }
    
    console.log('✅ n8n webhook content display completed at 2025-08-05 13:25:25');
}

function regenerateContent() {
    if (articleInput.value.trim()) {
        generateContent();
    } else {
        showError('Please enter content to regenerate posts.');
    }
}

async function copyToClipboard(platform) {
    let textToCopy = '';
    
    switch (platform) {
        case 'linkedin':
            const headline = linkedinHeadline?.textContent || '';
            const post = linkedinPost?.textContent || '';
            textToCopy = headline + '\n\n' + post;
            break;
        case 'x':
        case 'twitter':
            textToCopy = xPost?.textContent || '';
            break;
        case 'facebook':
            textToCopy = facebookPost?.textContent || '';
            break;
        default:
            console.error('Unknown platform for copy at 2025-08-05 13:25:25:', platform);
            return;
    }
    
    if (!textToCopy.trim()) {
        showToast('No content to copy', 'error');
        return;
    }
    
    try {
        await navigator.clipboard.writeText(textToCopy);
        showToast(`${platform.charAt(0).toUpperCase() + platform.slice(1)} content copied!`, 'success');
        console.log(`✅ Copied ${platform} content at 2025-08-05 13:25:25:`, textToCopy.substring(0, 50) + '...');
    } catch (error) {
        console.error('❌ Copy failed at 2025-08-05 13:25:25:', error);
        showToast('Failed to copy content', 'error');
    }
}

function initializeSidebar() {
    const menuItems = document.querySelectorAll('.menu-item');
    menuItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            menuItems.forEach(mi => mi.classList.remove('active'));
            this.classList.add('active');
            const sectionName = this.getAttribute('href').replace('#', '');
            showSection(sectionName);
        });
    });
    console.log('Sidebar initialized at 2025-08-05 13:25:25');
}

function showSection(sectionName) {
    const sections = document.querySelectorAll('.content-section');
    sections.forEach(section => section.classList.remove('active'));
    
    const targetSection = document.getElementById(sectionName);
    if (targetSection) {
        targetSection.classList.add('active');
        console.log('Showing section at 2025-08-05 13:25:25:', sectionName);
    } else {
        console.error('Section not found at 2025-08-05 13:25:25:', sectionName);
    }
    
    const menuItems = document.querySelectorAll('.menu-item');
    menuItems.forEach(item => {
        item.classList.remove('active');
        if (item.getAttribute('href') === '#' + sectionName) {
            item.classList.add('active');
        }
    });
    
    if (sectionName === 'history') loadPostHistory();
}

async function loadPostHistory() {
    console.log('Loading post history at 2025-08-05 13:25:25...');
    try {
        const response = await fetch('api/get_history.php', {
            headers: { 
                'X-Requested-With': 'XMLHttpRequest',
                'X-User-Login': 'BARIGYE-DAVIS',
                'X-Timestamp': '2025-08-05 13:25:25'
            }
        });
        
        const data = await response.json();
        if (response.ok && data.success) {
            console.log('Post history loaded at 2025-08-05 13:25:25:', data.posts.length, 'posts');
            displayPostHistory(data.posts);
        } else {
            console.error('Failed to load post history at 2025-08-05 13:25:25:', data.error);
        }
    } catch (error) {
        console.error('Error loading post history at 2025-08-05 13:25:25:', error);
    }
}

function displayPostHistory(posts) {
    const historyContainer = document.querySelector('#history .history-container');
    if (!historyContainer) {
        console.error('History container not found at 2025-08-05 13:25:25!');
        return;
    }
    
    if (posts.length === 0) {
        historyContainer.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>No posts yet</h3>
                <p>Start generating content to see your auto-saved history</p>
                <small>Current time: 2025-08-05 13:25:25 | User: BARIGYE-DAVIS | Source: n8n webhook HTTP</small>
            </div>
        `;
        return;
    }
    
    console.log('Displaying', posts.length, 'posts in history at 2025-08-05 13:25:25');
    
    const historyHTML = posts.map(post => `
        <div class="history-item" data-post-id="${post.id}">
            <div class="history-header">
                <span class="history-date">
                    <i class="fas fa-calendar"></i>
                    ${formatDate(post.created_at)}
                </span>
                <span class="auto-saved-badge">
                    <i class="fas fa-save"></i> Auto-saved (n8n webhook)
                </span>
                <div class="history-actions">
                    <button class="btn-reuse" onclick="reusePost(${post.id})">
                        <i class="fas fa-redo"></i> Reuse
                    </button>
                    <button class="btn-delete" onclick="deletePost(${post.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            
            <div class="history-content">
                <div class="original-content">
                    <h4>Original Content</h4>
                    <p>${escapeHtml(post.original_content.substring(0, 200))}${post.original_content.length > 200 ? '...' : ''}</p>
                </div>
                
                <div class="generated-posts">
                    <div class="mini-platform linkedin">
                        <strong><i class="fab fa-linkedin"></i> LinkedIn:</strong>
                        <p>${escapeHtml((post.linkedin_headline || 'No headline').substring(0, 100))}</p>
                    </div>
                    <div class="mini-platform twitter">
                        <strong><i class="fab fa-twitter"></i> X (Twitter):</strong>
                        <p>${escapeHtml((post.x_post || 'No content').substring(0, 100))}</p>
                    </div>
                    <div class="mini-platform facebook">
                        <strong><i class="fab fa-facebook"></i> Facebook:</strong>
                        <p>${escapeHtml((post.facebook_post || 'No content').substring(0, 100))}</p>
                    </div>
                </div>
            </div>
        </div>
    `).join('');
    
    historyContainer.innerHTML = historyHTML;
    console.log('History display completed at 2025-08-05 13:25:25');
}

function reusePost(postId) {
    console.log('Reusing post ID at 2025-08-05 13:25:25:', postId);
    
    fetch(`api/get_post.php?id=${postId}`, {
        headers: {
            'X-User-Login': 'BARIGYE-DAVIS',
            'X-Timestamp': '2025-08-05 13:25:25'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.post) {
            console.log('Post loaded for reuse at 2025-08-05 13:25:25:', data.post);
            
            articleInput.value = data.post.original_content;
            currentGeneratedContent = {
                linkedin_headline: data.post.linkedin_headline,
                linkedin_post: data.post.linkedin_post,
                x_post: data.post.x_post,
                facebook_post: data.post.facebook_post
            };
            
            displayGeneratedContent(currentGeneratedContent);
            showResults();
            showSection('generator');
            showToast('Content loaded successfully!', 'success');
        } else {
            console.error('Failed to load post at 2025-08-05 13:25:25:', data.error);
            showToast('Failed to load content', 'error');
        }
    })
    .catch(error => {
        console.error('Error reusing post at 2025-08-05 13:25:25:', error);
        showToast('Failed to load content', 'error');
    });
}

function deletePost(postId) {
    if (!confirm('Delete this post? This action cannot be undone.')) return;
    
    console.log('Deleting post ID at 2025-08-05 13:25:25:', postId);
    
    fetch('api/delete_post.php', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-User-Login': 'BARIGYE-DAVIS',
            'X-Timestamp': '2025-08-05 13:25:25'
        },
        body: JSON.stringify({ post_id: postId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Post deleted successfully at 2025-08-05 13:25:25');
            showToast('Post deleted successfully!', 'success');
            loadPostHistory();
        } else {
            console.error('Failed to delete post at 2025-08-05 13:25:25:', data.error);
            showToast('Failed to delete post', 'error');
        }
    })
    .catch(error => {
        console.error('Error deleting post at 2025-08-05 13:25:25:', error);
        showToast('Failed to delete post', 'error');
    });
}

// Utility functions
function showLoader() {
    if (loader) {
        loader.classList.remove('hidden');
        console.log('Loader shown at 2025-08-05 13:25:25');
    }
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Calling n8n Webhook & Auto-Saving...';
    }
}

function hideLoader() {
    if (loader) {
        loader.classList.add('hidden');
        console.log('Loader hidden at 2025-08-05 13:25:25');
    }
    if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-magic"></i> Generate Posts';
    }
}

function showError(message) {
    if (errorDiv) {
        errorDiv.textContent = message;
        errorDiv.classList.remove('hidden');
        console.log('Error shown at 2025-08-05 13:25:25:', message);
        setTimeout(() => hideError(), 8000);
    }
}

function hideError() {
    if (errorDiv) {
        errorDiv.classList.add('hidden');
        console.log('Error hidden at 2025-08-05 13:25:25');
    }
}

function showResults() {
    if (resultsDiv) {
        resultsDiv.classList.remove('hidden');
        resultsDiv.scrollIntoView({ behavior: 'smooth', block: 'start' });
        console.log('Results section shown and scrolled into view at 2025-08-05 13:25:25');
    } else {
        console.error('Results div not found at 2025-08-05 13:25:25!');
    }
}

function hideResults() {
    if (resultsDiv) {
        resultsDiv.classList.add('hidden');
        console.log('Results section hidden at 2025-08-05 13:25:25');
    }
}

function autoResizeTextarea() {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 300) + 'px';
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString() + ' - ' + date.toLocaleTimeString();
}

function escapeHtml(text) {
    if (!text) return '';
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return text.replace(/[&<>"']/g, m => map[m]);
}

function showToast(message, type = 'success') {
    const existingToasts = document.querySelectorAll('.toast');
    existingToasts.forEach(toast => toast.remove());
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'info' ? 'fa-info-circle' : 'fa-exclamation-circle'}"></i>
            <span>${message}</span>
        </div>
        <button class="toast-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    document.body.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 100);
    setTimeout(() => {
        if (toast.parentElement) {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }
    }, 5000);
    
    console.log('Toast shown at 2025-08-05 13:25:25:', message, type);
}

// Global exports
window.showSection = showSection;
window.copyToClipboard = copyToClipboard;
window.reusePost = reusePost;
window.deletePost = deletePost;

console.log('✅ Complete n8n webhook HTTP request dashboard ready - BARIGYE-DAVIS - 2025-08-05 13:25:25');
console.log('All functions included - posts WILL display from n8n webhook responses');
console.log('System ready to send HTTP requests to your n8n webhook and process responses');
console.log('Updated timestamp: 2025-08-05 13:25:25 | User: BARIGYE-DAVIS');