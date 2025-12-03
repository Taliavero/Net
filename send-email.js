const fetch = require('node-fetch');

exports.handler = async function(event, context) {
    // Only allow POST requests
    if (event.httpMethod !== 'POST') {
        return {
            statusCode: 405,
            body: JSON.stringify({ error: 'Method not allowed' })
        };
    }

    try {
        const { to, subject, template, data } = JSON.parse(event.body);
        
        const SENDGRID_API_KEY = process.env.SENDGRID_API_KEY;
        const SENDGRID_FROM_EMAIL = process.env.SENDGRID_FROM_EMAIL;
        
        let htmlContent = '';
        
        // Different email templates
        switch(template) {
            case 'booking_confirmed':
                htmlContent = `
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <style>
                            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                            .header { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                            .content { background: #f8fafc; padding: 30px; border-radius: 0 0 10px 10px; }
                            .booking-details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #8b5cf6; }
                            .footer { text-align: center; margin-top: 30px; color: #64748b; font-size: 12px; }
                        </style>
                    </head>
                    <body>
                        <div class="container">
                            <div class="header">
                                <h1>Service Booking Confirmed! 🎉</h1>
                                <p>Your automotive service has been confirmed</p>
                            </div>
                            <div class="content">
                                <h2>Hello ${data.customerName},</h2>
                                <p>Great news! Your service booking has been confirmed by ${data.garageName}.</p>
                                
                                <div class="booking-details">
                                    <h3>Booking Details:</h3>
                                    <p><strong>Service:</strong> ${data.serviceType}</p>
                                    <p><strong>Date:</strong> ${data.date}</p>
                                    <p><strong>Time:</strong> ${data.time}</p>
                                    <p><strong>Vehicle:</strong> ${data.vehicle}</p>
                                    <p><strong>Garage:</strong> ${data.garageName}</p>
                                    <p><strong>Address:</strong> ${data.garageAddress || data.garageLocation}</p>
                                    <p><strong>Booking ID:</strong> ${data.bookingId}</p>
                                    <p><strong>Estimated Price:</strong> KSh ${data.price}</p>
                                </div>
                                
                                <p><strong>Important Notes:</strong></p>
                                <ul>
                                    <li>Please arrive 10 minutes before your appointment</li>
                                    <li>Bring your vehicle registration documents</li>
                                    <li>Contact the garage if you need to reschedule</li>
                                    <li>Payment is made at the garage after service completion</li>
                                </ul>
                                
                                <p>You can view and manage your booking from your Clemotor Auto dashboard.</p>
                                
                                <div style="text-align: center; margin: 30px 0;">
                                    <a href="https://your-app-url.com/customer-dashboard.html" style="background: #8b5cf6; color: white; padding: 12px 30px; text-decoration: none; border-radius: 8px; display: inline-block;">View My Bookings</a>
                                </div>
                            </div>
                            <div class="footer">
                                <p>Clemotor Auto • Automotive Service Platform</p>
                                <p>Need help? Contact support@clemotorke.com</p>
                            </div>
                        </div>
                    </body>
                    </html>
                `;
                break;
                
            case 'booking_created':
                htmlContent = `
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <style>
                            body { font-family: Arial, sans-serif; }
                            .container { max-width: 600px; margin: 0 auto; }
                            .header { background: #f0f9ff; padding: 30px; text-align: center; }
                            .content { padding: 30px; }
                        </style>
                    </head>
                    <body>
                        <div class="container">
                            <div class="header">
                                <h1>Booking Received! 📋</h1>
                            </div>
                            <div class="content">
                                <h2>Hello ${data.customerName},</h2>
                                <p>Thank you for booking with Clemotor Auto!</p>
                                <p><strong>Booking ID:</strong> ${data.bookingId}</p>
                                <p><strong>Status:</strong> Pending confirmation from ${data.garageName}</p>
                                <p>You'll receive another email once the garage confirms your booking.</p>
                            </div>
                        </div>
                    </body>
                    </html>
                `;
                break;
                
            case 'booking_completed':
                htmlContent = `
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <style>
                            body { font-family: Arial, sans-serif; }
                            .container { max-width: 600px; margin: 0 auto; }
                            .header { background: #d1fae5; padding: 30px; text-align: center; }
                            .content { padding: 30px; }
                        </style>
                    </head>
                    <body>
                        <div class="container">
                            <div class="header">
                                <h1>Service Completed! ✅</h1>
                            </div>
                            <div class="content">
                                <h2>Hello ${data.customerName},</h2>
                                <p>Your service has been completed by ${data.garageName}.</p>
                                <p><strong>Service:</strong> ${data.serviceType}</p>
                                <p><strong>Final Amount:</strong> KSh ${data.price}</p>
                                <p>Thank you for choosing Clemotor Auto!</p>
                            </div>
                        </div>
                    </body>
                    </html>
                `;
                break;
                
            default:
                htmlContent = `<p>${data.message || 'Notification from Clemotor Auto'}</p>`;
        }
        
        const response = await fetch('https://api.sendgrid.com/v3/mail/send', {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${SENDGRID_API_KEY}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                personalizations: [{
                    to: [{ email: to }],
                    subject: subject
                }],
                from: { email: SENDGRID_FROM_EMAIL, name: 'Clemotor Auto' },
                content: [{
                    type: 'text/html',
                    value: htmlContent
                }]
            })
        });
        
        if (response.ok) {
            return {
                statusCode: 200,
                body: JSON.stringify({ message: 'Email sent successfully' })
            };
        } else {
            const error = await response.text();
            return {
                statusCode: response.status,
                body: JSON.stringify({ error: 'Failed to send email', details: error })
            };
        }
        
    } catch (error) {
        return {
            statusCode: 500,
            body: JSON.stringify({ error: 'Internal server error', details: error.message })
        };
    }
};