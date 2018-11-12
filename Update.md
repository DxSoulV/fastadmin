

20181110
1、新增用户验证UserAuth中的set、addAllowField，用于设置扩展属性；
2、完善用户等级功能，新增user_level表，具有level标识图片，并相应新增后台菜单；

20181104
！！！重要更新:框架有了用户端，两端变三端，开发更高效
1.新增框架用户端，有user模块和userend脚本，文件结构和功能类似于后台admin模块和backend脚本，便于进行用户端快速开发。
2.新增user_rule表部分字段，修改相关记录，详见fastadmin.sql文件底部。
3.新增用户日志功能。
4.新增用户积分功能。
5.在application下新增三端（前端、后端、用户端）共用语言包，并修改语言包调用函数。
6.修改cmd命令CRUD,同时建立admin、user模块的相关文件，如controller和view文件、共用语言包，以及\app\user\controller\Base和\app\user\controller\Base脚本（如若不需要，可删除），模型和验证类文件默认存放目录由admin改至common下；如果生成成功，而运行提示未找到相应的控件，请核对命名空间中admin和user是否符合（因暂未对生成模板修改）。
7.新建cmd命令usermenu，用于管理user菜单，用法与cmd命令menu一致。
8.修改首页用户中心链接地址，略过原来的index/user/index，跳到新的用户中心user/index/index。
克隆地址:https://gitee.com/raorf/fastadmin.git
用法：覆盖掉原fastadmin。覆盖前请先备份原工作代码。git高手可以使用增量更新。
