import RoleController from './RoleController'
import UserController from './UserController'
import Settings from './Settings'

const Controllers = {
    RoleController: Object.assign(RoleController, RoleController),
    UserController: Object.assign(UserController, UserController),
    Settings: Object.assign(Settings, Settings),
}

export default Controllers