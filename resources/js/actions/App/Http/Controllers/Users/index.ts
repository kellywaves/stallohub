import ActivateUserController from './ActivateUserController'
import SuspendUserController from './SuspendUserController'
import BanUserController from './BanUserController'
import DeactivateUserController from './DeactivateUserController'
import UserStatusHistoryController from './UserStatusHistoryController'

const Users = {
    ActivateUserController: Object.assign(ActivateUserController, ActivateUserController),
    SuspendUserController: Object.assign(SuspendUserController, SuspendUserController),
    BanUserController: Object.assign(BanUserController, BanUserController),
    DeactivateUserController: Object.assign(DeactivateUserController, DeactivateUserController),
    UserStatusHistoryController: Object.assign(UserStatusHistoryController, UserStatusHistoryController),
}

export default Users