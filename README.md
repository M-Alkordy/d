# tikmool_dashboard



## Getting started

To make it easy for you to get started with GitLab, here's a list of recommended next steps.

Already a pro? Just edit this README.md and make it your own. Want to make it easy? [Use the template at the bottom](#editing-this-readme)!

## Add your files

- [ ] [Create](https://docs.gitlab.com/ee/user/project/repository/web_editor.html#create-a-file) or [upload](https://docs.gitlab.com/ee/user/project/repository/web_editor.html#upload-a-file) files
- [ ] [Add files using the command line](https://docs.gitlab.com/topics/git/add_files/#add-files-to-a-git-repository) or push an existing Git repository with the following command:

```
cd existing_repo
git remote add origin https://gitlab.com/issaa.mohammad12/tikmool_dashboard.git
git branch -M main
git push -uf origin main
```

## Integrate with your tools

- [ ] [Set up project integrations](https://gitlab.com/issaa.mohammad12/tikmool_dashboard/-/settings/integrations)

## Collaborate with your team

- [ ] [Invite team members and collaborators](https://docs.gitlab.com/ee/user/project/members/)
- [ ] [Create a new merge request](https://docs.gitlab.com/ee/user/project/merge_requests/creating_merge_requests.html)
- [ ] [Automatically close issues from merge requests](https://docs.gitlab.com/ee/user/project/issues/managing_issues.html#closing-issues-automatically)
- [ ] [Enable merge request approvals](https://docs.gitlab.com/ee/user/project/merge_requests/approvals/)
- [ ] [Set auto-merge](https://docs.gitlab.com/user/project/merge_requests/auto_merge/)

## Test and Deploy

Use the built-in continuous integration in GitLab.

- [ ] [Get started with GitLab CI/CD](https://docs.gitlab.com/ee/ci/quick_start/)
- [ ] [Analyze your code for known vulnerabilities with Static Application Security Testing (SAST)](https://docs.gitlab.com/ee/user/application_security/sast/)
- [ ] [Deploy to Kubernetes, Amazon EC2, or Amazon ECS using Auto Deploy](https://docs.gitlab.com/ee/topics/autodevops/requirements.html)
- [ ] [Use pull-based deployments for improved Kubernetes management](https://docs.gitlab.com/ee/user/clusters/agent/)
- [ ] [Set up protected environments](https://docs.gitlab.com/ee/ci/environments/protected_environments.html)

***

# Editing this README

When you're ready to make this README your own, just edit this file and use the handy template below (or feel free to structure it however you want - this is just a starting point!). Thanks to [makeareadme.com](https://www.makeareadme.com/) for this template.

## Suggestions for a good README

Every project is different, so consider which of these sections apply to yours. The sections used in the template are suggestions for most open source projects. Also keep in mind that while a README can be too long and detailed, too long is better than too short. If you think your README is too long, consider utilizing another form of documentation rather than cutting out information.

## Name
Choose a self-explaining name for your project.

## Description
Let people know what your project can do specifically. Provide context and add a link to any reference visitors might be unfamiliar with. A list of Features or a Background subsection can also be added here. If there are alternatives to your project, this is a good place to list differentiating factors.

## Badges
On some READMEs, you may see small images that convey metadata, such as whether or not all the tests are passing for the project. You can use Shields to add some to your README. Many services also have instructions for adding a badge.

## Visuals
Depending on what you are making, it can be a good idea to include screenshots or even a video (you'll frequently see GIFs rather than actual videos). Tools like ttygif can help, but check out Asciinema for a more sophisticated method.

## Installation
Within a particular ecosystem, there may be a common way of installing things, such as using Yarn, NuGet, or Homebrew. However, consider the possibility that whoever is reading your README is a novice and would like more guidance. Listing specific steps helps remove ambiguity and gets people to using your project as quickly as possible. If it only runs in a specific context like a particular programming language version or operating system or has dependencies that have to be installed manually, also add a Requirements subsection.

## Usage
Use examples liberally, and show the expected output if you can. It's helpful to have inline the smallest example of usage that you can demonstrate, while providing links to more sophisticated examples if they are too long to reasonably include in the README.

## Support
Tell people where they can go to for help. It can be any combination of an issue tracker, a chat room, an email address, etc.

## Roadmap
If you have ideas for releases in the future, it is a good idea to list them in the README.

## Contributing
State if you are open to contributions and what your requirements are for accepting them.

For people who want to make changes to your project, it's helpful to have some documentation on how to get started. Perhaps there is a script that they should run or some environment variables that they need to set. Make these steps explicit. These instructions could also be useful to your future self.

You can also document commands to lint the code or run tests. These steps help to ensure high code quality and reduce the likelihood that the changes inadvertently break something. Having instructions for running tests is especially helpful if it requires external setup, such as starting a Selenium server for testing in a browser.

## Authors and acknowledgment
Show your appreciation to those who have contributed to the project.

## License
For open source projects, say how it is licensed.

## Project status
If you have run out of energy or time for your project, put a note at the top of the README saying that development has slowed down or stopped completely. Someone may choose to fork your project or volunteer to step in as a maintainer or owner, allowing your project to keep going. You can also make an explicit request for maintainers.

# Tikmool E-commerce Platform

## Free Delivery Management System

### Overview
The free delivery system allows administrators to set up automatic free shipping for specific days of the week and date ranges. This feature is managed at the country level, allowing different delivery policies for different regions.

### Features

#### 1. Weekly Free Delivery Days
- Set specific days of the week for free delivery (Sunday through Saturday)
- Multiple days can be selected
- Applies automatically to all orders on selected days

#### 2. Date Range Free Delivery Periods
- Create custom date ranges for promotional free delivery periods
- Add descriptions for special offers (e.g., "Ramadan Special", "Summer Sale")
- Manage multiple overlapping periods
- Historical tracking of when periods were created

#### 3. API Integration
- JavaScript utilities for checking free delivery availability
- Real-time validation in the frontend
- Integration with order processing system

### Usage

#### For Administrators

1. **Navigate to Country Management**
   - Go to Admin Panel → Countries
   - Click on any country to view details

2. **Managing Weekly Free Delivery Days**
   - Click "إدارة أيام التوصيل المجاني" button
   - Select the days of the week for free delivery
   - Save changes

3. **Managing Date Range Periods**
   - Click "إدارة فترات التوصيل المجاني" button
   - Add new periods with start date, end date, and description
   - View existing periods in the table
   - Delete periods as needed

4. **When Adding New Countries**
   - Free delivery days can be set during country creation
   - Additional periods can be added after creation

#### For Developers

```javascript
// Check if free delivery is available
const isAvailable = isFreeDeliveryAvailable(countryData, '2024-01-15');

// Get the reason for free delivery
const reason = getFreeDeliveryReason(countryData, '2024-01-15');

// Show free delivery indicator in UI
showFreeDeliveryIndicator('#delivery-info', countryData, '2024-01-15');
```

### Database Structure

#### Countries Collection Fields Added:
- `free_delivery_days`: Array of integers (0-6, where 0=Sunday)
- `free_delivery_periods`: Array of objects with:
  - `start_date`: String (YYYY-MM-DD)
  - `end_date`: String (YYYY-MM-DD)
  - `description`: String (optional)
  - `created_at`: DateTime

### API Methods

#### Country Model Methods:
- `updateFreeDeliveryDays($connection, $countryId, $days)`
- `addFreeDeliveryPeriod($connection, $countryId, $startDate, $endDate, $description)`
- `removeFreeDeliveryPeriod($connection, $countryId, $periodIndex)`
- `isFreeDeliveryAvailable($connection, $countryId, $date)`

### Business Logic

1. **Priority**: Date range periods take precedence over weekly days
2. **Validation**: Start date must be before end date
3. **Multiple Periods**: Overlapping periods are allowed
4. **Time Zone**: All dates are processed in server timezone

### User Interface

- Clean, intuitive modals for management
- Real-time validation
- Arabic language support
- Responsive design
- Visual indicators for free delivery status

### Best Practices

1. **Planning Promotions**: Set up date ranges well in advance
2. **Communication**: Use descriptive names for promotional periods
3. **Monitoring**: Regularly review and clean up expired periods
4. **Testing**: Always test free delivery logic before major promotions
