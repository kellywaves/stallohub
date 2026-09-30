import RoleController from './RoleController'
import UserController from './UserController'
import CategoryController from './CategoryController'
import BusinessUserController from './BusinessUserController'
import TeamInvitationController from './TeamInvitationController'
import ResendTeamInvitationController from './ResendTeamInvitationController'
import PendingInvitationAcceptanceController from './PendingInvitationAcceptanceController'
import Admin from './Admin'
import BusinessInvitationController from './BusinessInvitationController'
import InvitationAcceptanceController from './InvitationAcceptanceController'
import InvitationRegistrationController from './InvitationRegistrationController'
import Settings from './Settings'

const Controllers = {
    RoleController: Object.assign(RoleController, RoleController),
    UserController: Object.assign(UserController, UserController),
    CategoryController: Object.assign(CategoryController, CategoryController),
    BusinessUserController: Object.assign(BusinessUserController, BusinessUserController),
    TeamInvitationController: Object.assign(TeamInvitationController, TeamInvitationController),
    ResendTeamInvitationController: Object.assign(ResendTeamInvitationController, ResendTeamInvitationController),
    PendingInvitationAcceptanceController: Object.assign(PendingInvitationAcceptanceController, PendingInvitationAcceptanceController),
    Admin: Object.assign(Admin, Admin),
    BusinessInvitationController: Object.assign(BusinessInvitationController, BusinessInvitationController),
    InvitationAcceptanceController: Object.assign(InvitationAcceptanceController, InvitationAcceptanceController),
    InvitationRegistrationController: Object.assign(InvitationRegistrationController, InvitationRegistrationController),
    Settings: Object.assign(Settings, Settings),
}

export default Controllers