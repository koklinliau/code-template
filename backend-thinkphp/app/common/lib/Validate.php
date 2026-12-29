<?php

namespace app\common\lib;

class Validate
{
    public static function check($validateData, $validateClass, $sceneValue = null, $dataReturn = 0)
    {
        // 有场景走场景校验，无场景直接校验（think\Validate::scene() 返回 $this，链式写法与 yzh52521 版一致）
        $sceneValue == null
            ? $validation = $validateClass->check($validateData)
            : $validation = $validateClass->scene($sceneValue)->check($validateData);

        if (!$validation) {
            $data = $validateClass->getError();

            if (!$dataReturn) {
                throwExceptionMsg($data);
            }

            return $data;
        }

        return false;
    }

    public static function multiCheck($arrayOfValidation)
    {
        foreach ($arrayOfValidation as $validationEachValue) {
            $arr = [];
            foreach ($validationEachValue as $validationQuery) {
                $arr[] = $validationQuery;
            }

            if (count($validationEachValue) < 2) {
                throwExceptionMsg('not valid object array');
            }

            count($validationEachValue) == 2
                ? $data = self::check($arr[0], $arr[1])
                : $data = self::check($arr[0], $arr[1], $arr[2]);

            if ($data) {
                return $data;
            }
        }
    }
}
