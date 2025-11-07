# Sample Election Configuration Guide

## Overview
This document outlines the configuration used for the sample CSC election with passkey "SAMPLE2025" and provides guidance for creating similar elections in the future.

## Sample Election Details

### Election Information
- **Title**: Sample CSC Election 2025
- **Type**: CSC (College Student Council)
- **Passkey**: SAMPLE2025
- **Status**: Active
- **Duration**: 7 days from creation

### Positions Structure
The sample election includes 3 standard CSC positions:

1. **Governor** (max_votes: 1)
   - 2 candidates
   - Primary leadership position

2. **Vice Governor** (max_votes: 1)
   - 2 candidates
   - Secondary leadership position

3. **Board Members** (max_votes: 8)
   - 8 candidates
   - Multiple selection allowed

### Candidate Distribution
Total of 12 candidates distributed across positions:
- Governor: 2 candidates
- Vice Governor: 2 candidates
- Board Members: 8 candidates

### Sample Candidate Data
Each candidate includes:
- Full name (realistic Filipino names)
- College affiliation (CICS, CBEA, CHM, CTED, CA, CCJE)
- Year and section
- Campaign slogan
- Platform statement

## Access Information

### For Students
- **Direct URL**: `http://localhost:8080/user/vote.php?election_id=135&passkey=SAMPLE2025`
- **Passkey**: SAMPLE2025
- **Elections Page**: `http://localhost:8080/user/elections.php`

### For Administrators
- **Admin Dashboard**: `http://localhost:8080/admin/dashboard.php`
- **Election Management**: Available through admin interface

## Configuration for Future Elections

### 1. Election Creation Process
When creating new elections through the admin interface:

1. **Basic Information**
   - Set appropriate title
   - Select election type (CSC, ColSC, ClassSC)
   - Add description

2. **Security Configuration**
   - Set a strong passkey (minimum 8 characters)
   - Use format: [PREFIX][YEAR] (e.g., SAMPLE2025, DEMO2025)
   - Ensure passkey is communicated securely to eligible voters

3. **Timing Configuration**
   - Set start date (when voting begins)
   - Set end date (when voting closes)
   - Ensure adequate voting period (recommended: 3-7 days)

4. **Status Management**
   - Set to 'active' when ready for voting
   - Set to 'inactive' for testing or preparation

### 2. Position Setup
For CSC elections, standard positions include:
- Governor (1 vote)
- Vice Governor (1 vote)
- Board Members (multiple votes, typically 6-8)

### 3. Candidate Management
- Add candidates through admin interface
- Ensure diverse representation across colleges
- Include meaningful slogans and platforms
- Verify candidate eligibility before adding

### 4. Passkey Best Practices
- Use memorable but secure passkeys
- Include year for context
- Avoid easily guessable patterns
- Document passkey distribution method
- Consider different passkeys for different election types

### 5. Testing Checklist
Before making an election live:
- [ ] Verify all positions are created
- [ ] Confirm all candidates are added
- [ ] Test passkey validation
- [ ] Check voting flow
- [ ] Verify navigation between positions
- [ ] Test vote submission
- [ ] Confirm election timing

## Technical Implementation

### Database Structure
The sample election demonstrates proper use of:
- `elections` table with passkey field
- `positions` table with display_order and max_votes
- `candidates` table with complete candidate information
- Proper foreign key relationships

### Security Features
- Passkey validation before voting access
- CSRF protection on forms
- Session management for admin access
- Input validation and sanitization

### Navigation Features
- Seamless position navigation with passkey preservation
- Quick navigation between positions
- Proper error handling and redirects

## Maintenance

### Regular Tasks
- Monitor election status and timing
- Review candidate information for accuracy
- Ensure passkey security is maintained
- Clean up test elections periodically

### Troubleshooting
- Check election status if voting is not accessible
- Verify passkey format and case sensitivity
- Confirm election timing is within active period
- Review database connections if errors occur

## Support

For technical issues or questions about election setup:
1. Check this documentation first
2. Review admin interface help sections
3. Consult system logs for error details
4. Contact system administrator if needed

---
*Last updated: October 28, 2025*
*Sample Election ID: 135*
*Passkey: SAMPLE2025*